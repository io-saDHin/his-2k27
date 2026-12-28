#!/usr/bin/env python3
"""
ZKTeco biometric bridge for the Hospital HMS (P16).

Connects to ZKTeco fingerprint/face machines over TCP/IP (port 4370) using
pyzk, pulls attendance punch logs into the HMS SQLite database, dedupes them,
updates device sync state, logs every event, processes punches into
attendance_processed, and exposes a small REST API.

Usage:
    python3 zk_service.py                     # daemon: API + poll every 5 min
    python3 zk_service.py --once              # single poll cycle, then exit
    python3 zk_service.py --device 3          # poll one device only
    python3 zk_service.py --port 8090 --interval 300

Cron alternative (no daemon):  */5 * * * *  python3 /root/his/zk_bridge/zk_service.py --once

REST API (default http://127.0.0.1:8090):
    GET /health
    GET /api/attendance/sync/{device_id}     manual sync for one device
    GET /api/attendance/raw-logs?device_id=&employee_id=&from=&to=&limit=
    GET /api/attendance/processed?date=YYYY-MM-DD
"""

import argparse
import hashlib
import json
import sqlite3
import sys
import threading
import time
import traceback
from datetime import datetime, timedelta
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urlparse, parse_qs

# pyzk is vendored (pure python, no pip needed)
sys.path.insert(0, str(Path(__file__).parent / "vendor" / "pyzk-0.9"))
try:
    from zk import ZK
    HAVE_PYZK = True
except Exception:
    HAVE_PYZK = False

DB_PATH = "/root/his/database/database.sqlite"
# ZK device admin password if the terminal has one set (most don't)
DEVICE_PASSWORD = None

# ZKTeco attendance status codes -> our punch_type
PUNCH_MAP = {0: "in", 1: "out", 4: "ot_in", 5: "ot_out"}
VERIFY_MAP = {0: "finger", 1: "finger", 2: "card", 3: "face", 4: "pin", 15: "face"}


# ---------------------------------------------------------------- DB helpers

def db():
    con = sqlite3.connect(DB_PATH, timeout=15, check_same_thread=False)
    con.row_factory = sqlite3.Row
    con.execute("PRAGMA journal_mode=WAL")
    con.execute("PRAGMA busy_timeout=10000")
    return con


def now_str():
    return datetime.now().strftime("%Y-%m-%d %H:%M:%S")


def log_event(con, device_id, event, message, status="ok", retry=0):
    con.execute(
        "INSERT INTO zk_sync_logs (device_id,event,message,status,retry_count,created_at,updated_at)"
        " VALUES (?,?,?,?,?,?,?)",
        (device_id, event, message, status, retry, now_str(), now_str()),
    )
    con.commit()


def set_device(con, device_id, **fields):
    sets = ", ".join(f"{k}=?" for k in fields)
    vals = list(fields.values()) + [now_str()]
    con.execute(f"UPDATE zk_devices SET {sets}, updated_at=? WHERE id=?", vals + [device_id])
    con.commit()


# ------------------------------------------------------- punch generation

def simulate_punches(con, since):
    """Deterministic demo punches for devices flagged simulator=1.
    Mirrors the PHP ZkClient simulator: shift-unaware 08:00/16:00 window,
    ~85% show-up, skips weekends, stable per employee+day."""
    emps = con.execute(
        "SELECT id, zk_user_id FROM employees WHERE status='active' AND zk_user_id IS NOT NULL"
    ).fetchall()
    out = []
    day = since.date()
    today = datetime.now().date()
    while day <= today:
        if day.weekday() < 5:  # Mon-Fri
            for e in emps:
                key = f"{e['zk_user_id']}|{day}"
                if int(hashlib.md5(key.encode()).hexdigest(), 16) % 100 > 85:
                    continue
                base_in = 8 * 60 + int(hashlib.md5(("in" + key).encode()).hexdigest(), 16) % 45
                base_out = 16 * 60 + int(hashlib.md5(("out" + key).encode()).hexdigest(), 16) % 120
                d = datetime.combine(day, datetime.min.time())
                out.append({
                    "zk_user_id": e["zk_user_id"],
                    "employee_id": e["id"],
                    "punch_time": (d + timedelta(minutes=base_in)).strftime("%Y-%m-%d %H:%M:%S"),
                    "punch_type": "in",
                    "verify_mode": "finger",
                })
                out.append({
                    "zk_user_id": e["zk_user_id"],
                    "employee_id": e["id"],
                    "punch_time": (d + timedelta(minutes=base_out)).strftime("%Y-%m-%d %H:%M:%S"),
                    "punch_type": "out",
                    "verify_mode": "finger",
                })
        day += timedelta(days=1)
    return out


def zk_ts_to_str(ts):
    """pyzk returns YYYYMMDDHHMMSS int -> 'YYYY-MM-DD HH:MM:SS'."""
    s = str(int(ts))
    return f"{s[0:4]}-{s[4:6]}-{s[6:8]} {s[8:10]}:{s[10:12]}:{s[12:14]}"


def fetch_real_punches(device, since):
    """Pull attendance from a real device via pyzk. Returns list of punch dicts."""
    zk = ZK(device["ip_address"], port=int(device["port"] or 4370),
            timeout=10, password=DEVICE_PASSWORD, ommit_ping=False)
    try:
        zk.connect()
        try:
            zk.disable_device()   # halt the keypad while we read
        except Exception:
            pass
        raw = zk.get_attendance() or []
        punches = []
        for uid, ts, status, punch in raw:
            ptime = zk_ts_to_str(ts)
            if ptime < since.strftime("%Y-%m-%d %H:%M:%S"):
                continue
            punches.append({
                "zk_user_id": str(uid),
                "employee_id": None,  # resolved below
                "punch_time": ptime,
                "punch_type": PUNCH_MAP.get(int(status), "in"),
                "verify_mode": VERIFY_MAP.get(int(punch) if punch is not None else 0, "finger"),
            })
        return punches
    finally:
        try:
            zk.enable_device()
        except Exception:
            pass
        try:
            zk.disconnect()
        except Exception:
            pass


# ------------------------------------------------------------- sync logic

def sync_device(con, device, do_process=True):
    """Pull punches for one device. Returns dict result."""
    did = device["id"]
    since = device["last_sync_at"] or (datetime.now() - timedelta(days=2)).strftime("%Y-%m-%d %H:%M:%S")
    retries = device["consecutive_failures"] or 0

    try:
        if device["simulator"]:
            punches = simulate_punches(con, datetime.fromisoformat(since))
        else:
            if not HAVE_PYZK:
                raise RuntimeError("pyzk library not available (vendor/pyzk-0.9 missing)")
            punches = fetch_real_punches(device, since)
    except Exception as e:
        retries += 1
        new_status = "error" if retries >= 3 else "offline"
        set_device(con, did, status=new_status, consecutive_failures=retries)
        log_event(con, did, "pull", f"Pull failed: {e} (attempt {retries})", "fail", retries)
        if retries == 3:
            log_event(con, did, "alert", f"Device {device['name']} offline — 3 consecutive failures", "fail")
        return {"device": device["name"], "ok": False, "error": str(e), "inserted": 0}

    # map zk_user_id -> employee_id
    id_map = {r["zk_user_id"]: r["id"] for r in
              con.execute("SELECT id, zk_user_id FROM employees WHERE zk_user_id IS NOT NULL")}

    inserted = 0
    max_punch = None
    for p in punches:
        p["employee_id"] = id_map.get(p["zk_user_id"])
        cur = con.execute(
            "INSERT OR IGNORE INTO attendance_raw_log"
            " (device_id,employee_id,zk_user_id,punch_time,punch_type,verify_mode,synced_at,created_at,updated_at)"
            " VALUES (?,?,?,?,?,?,?,?,?)",
            (did, p["employee_id"], p["zk_user_id"], p["punch_time"],
             p["punch_type"], p["verify_mode"], now_str(), now_str(), now_str()),
        )
        # sqlite counts matched rows via changes(); INSERT OR IGNORE gives 0 on dup
        if cur.rowcount:
            inserted += 1
            if max_punch is None or p["punch_time"] > max_punch:
                max_punch = p["punch_time"]

    set_device(con, did, status="online", consecutive_failures=0,
               last_sync_at=now_str(),
               **({"last_punch_at": max_punch} if max_punch else {}))
    log_event(con, did, "pull",
              f"Pulled {inserted} new punch(es)" + (" (simulated)" if device["simulator"] else ""), "ok")

    # alert if device silent for 24h
    recent = con.execute(
        "SELECT COUNT(*) c FROM attendance_raw_log WHERE device_id=? AND punch_time>=?",
        (did, (datetime.now() - timedelta(days=1)).strftime("%Y-%m-%d %H:%M:%S"))).fetchone()["c"]
    if inserted == 0 and recent == 0:
        log_event(con, did, "alert", f"No punch data received from {device['name']} in 24h", "fail")

    result = {"device": device["name"], "ok": True, "inserted": inserted}
    if do_process:
        result["processed"] = process_attendance(con)
    return result


def sync_all(con, device_id=None):
    if device_id:
        devices = con.execute("SELECT * FROM zk_devices WHERE id=?", (device_id,)).fetchall()
    else:
        devices = con.execute("SELECT * FROM zk_devices WHERE enabled=1").fetchall()
    results = [sync_device(con, dict(d)) for d in devices]
    return results


# ------------------------------------------------------- attendance processing

def _to_min(t):
    try:
        h, m = (t or "0:0").split(":")[:2]
        return int(h) * 60 + int(m)
    except Exception:
        return 0


def process_attendance(con):
    """Unprocessed punches -> attendance_processed rows.
    Pairs in/out punches into sessions (handles lunch gaps <4h and night
    shifts), compares with the employee's shift, upserts per employee+date."""
    rows = con.execute(
        "SELECT r.*, e.name FROM attendance_raw_log r"
        " LEFT JOIN employees e ON e.id = r.employee_id"
        " WHERE r.processed_at IS NULL AND r.employee_id IS NOT NULL"
        " ORDER BY r.employee_id, r.punch_time").fetchall()
    if not rows:
        return {"created": 0, "updated": 0}

    # build sessions per employee
    sessions = {}
    open_sess = {}
    for r in rows:
        eid = r["employee_id"]
        pt = r["punch_time"]
        if r["punch_type"] in ("in", "ot_in"):
            if eid in open_sess:
                sessions[eid][open_sess[eid]]["out"] = pt
            sessions.setdefault(eid, []).append({"in": pt, "out": None, "ids": [r["id"]]})
            open_sess[eid] = len(sessions[eid]) - 1
        elif r["punch_type"] in ("out", "ot_out") and eid in open_sess:
            idx = open_sess[eid]
            sessions[eid][idx]["out"] = pt
            sessions[eid][idx]["ids"].append(r["id"])
            del open_sess[eid]
        elif eid in open_sess:
            sessions[eid][open_sess[eid]]["ids"].append(r["id"])

    # shift lookup cache: employee_id -> (start_min, end_min, late_tol, early_tol)
    shift_cache = {}

    def shift_for(eid, date_str):
        if eid in shift_cache:
            return shift_cache[eid]
        row = con.execute(
            "SELECT s.start_time, s.end_time, s.late_tolerance, s.early_leave_tolerance"
            " FROM employee_shifts es JOIN shifts s ON s.id = es.shift_id"
            " WHERE es.employee_id=? AND es.effective_from<=?"
            " ORDER BY es.effective_from DESC, es.id DESC LIMIT 1",
            (eid, date_str)).fetchone()
        if row:
            shift_cache[eid] = (_to_min(row["start_time"]), _to_min(row["end_time"]),
                                row["late_tolerance"] or 0, row["early_leave_tolerance"] or 0)
        else:
            shift_cache[eid] = (8 * 60, 16 * 60, 10, 0)
        return shift_cache[eid]

    created = updated = 0
    processed_ids = []

    for eid, slist in sessions.items():
        # group sessions by check-in date, merge <4h gaps, pick longest
        per_date = {}
        for s in slist:
            d = s["in"][:10]
            per_date.setdefault(d, []).append(s)
        for d, day_sessions in per_date.items():
            day_sessions.sort(key=lambda s: s["in"])
            merged = []
            for s in day_sessions:
                if merged and merged[-1]["out"]:
                    gap = (datetime.fromisoformat(s["in"]) -
                           datetime.fromisoformat(merged[-1]["out"])).total_seconds() / 60
                    if gap < 240:
                        if s["out"] and (not merged[-1]["out"] or s["out"] > merged[-1]["out"]):
                            merged[-1]["out"] = s["out"]
                        merged[-1]["ids"] += s["ids"]
                        continue
                merged.append(dict(s))
            winner = max(merged, key=lambda s: (
                (datetime.fromisoformat(s["out"]) - datetime.fromisoformat(s["in"])).total_seconds()
                if s["out"] else 0))
            all_ids = [i for s in merged for i in s["ids"]]

            check_in = datetime.fromisoformat(winner["in"])
            check_out = datetime.fromisoformat(winner["out"]) if winner["out"] else None
            start_min, end_min, late_tol, early_tol = shift_for(eid, d)
            night = end_min <= start_min

            shift_start = datetime.combine(check_in.date(), datetime.min.time()) + timedelta(minutes=start_min)
            shift_end = datetime.combine(check_in.date(), datetime.min.time()) + timedelta(minutes=end_min)
            if night:
                shift_end += timedelta(days=1)
            if check_in < shift_start:
                shift_start -= timedelta(days=1) if night else timedelta(0)

            late_min = max(0, int((check_in - shift_start).total_seconds() // 60) - late_tol) \
                if check_in > shift_start else 0
            ot_hours = 0.0
            early = False
            hours = None
            if check_out:
                hours = round((check_out - check_in).total_seconds() / 3600, 2)
                if check_out < shift_end - timedelta(minutes=early_tol):
                    early = True
                if check_out > shift_end:
                    ot_hours = round((check_out - shift_end).total_seconds() / 3600, 2)

            status = "late" if late_min > 0 else ("early_leave" if early else
                     ("overtime" if ot_hours > 0 else "present"))

            existed = con.execute(
                "SELECT id FROM attendance_processed WHERE employee_id=? AND work_date=?",
                (eid, d)).fetchone()
            con.execute(
                "INSERT OR REPLACE INTO attendance_processed"
                " (device_id,employee_id,zk_user_id,work_date,check_in,check_out,working_hours,"
                "  late_minutes,overtime_hours,status,processed_at,created_at,updated_at)"
                " VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
                (None, eid, None, d,
                 check_in.strftime("%H:%M"), check_out.strftime("%H:%M") if check_out else None,
                 hours, late_min, ot_hours, status, now_str(), now_str(), now_str()))
            created, updated = (created, updated + 1) if existed else (created + 1, updated)
            processed_ids += all_ids

    # mark strays (e.g. lone "out" punches, employees with no session) processed too
    seen = set(processed_ids)
    processed_ids += [r["id"] for r in rows if r["id"] not in seen]

    if processed_ids:
        con.execute(
            f"UPDATE attendance_raw_log SET processed_at=?, updated_at=? WHERE id IN "
            f"({','.join('?' * len(processed_ids))})",
            [now_str(), now_str()] + processed_ids)
    con.commit()
    return {"created": created, "updated": updated}


# ------------------------------------------------------------------- REST API

class ApiHandler(BaseHTTPRequestHandler):
    con = None  # shared sqlite connection (thread-safe enough for reads)

    def _json(self, code, obj):
        body = json.dumps(obj, default=str).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, *a):
        pass

    def do_GET(self):
        u = urlparse(self.path)
        path = u.path.rstrip("/") or "/"
        q = parse_qs(u.query)
        try:
            if path == "/health":
                n = self.con.execute("SELECT COUNT(*) c FROM zk_devices WHERE enabled=1").fetchone()["c"]
                return self._json(200, {"ok": True, "devices": n, "time": now_str()})

            if path.startswith("/api/attendance/sync/"):
                did = path.rsplit("/", 1)[-1]
                res = sync_all(self.con, int(did))
                return self._json(200, {"results": res})

            if path == "/api/attendance/raw-logs":
                sql = ("SELECT r.id, r.device_id, d.name device, r.employee_id, e.name employee,"
                       " r.zk_user_id, r.punch_time, r.punch_type, r.verify_mode, r.synced_at"
                       " FROM attendance_raw_log r"
                       " LEFT JOIN zk_devices d ON d.id=r.device_id"
                       " LEFT JOIN employees e ON e.id=r.employee_id WHERE 1=1")
                args = []
                for col, key in (("r.device_id", "device_id"), ("r.employee_id", "employee_id")):
                    if q.get(key):
                        sql += f" AND {col}=?"; args.append(int(q[key][0]))
                if q.get("from"):
                    sql += " AND r.punch_time>=?"; args.append(q["from"][0])
                if q.get("to"):
                    sql += " AND r.punch_time<=?"; args.append(q["to"][0])
                sql += " ORDER BY r.punch_time DESC LIMIT ?"
                args.append(min(int(q.get("limit", [200])[0]), 2000))
                rows = [dict(r) for r in self.con.execute(sql, args)]
                return self._json(200, {"count": len(rows), "logs": rows})

            if path == "/api/attendance/processed":
                sql = ("SELECT p.*, e.name employee FROM attendance_processed p"
                       " LEFT JOIN employees e ON e.id=p.employee_id WHERE 1=1")
                args = []
                if q.get("date"):
                    sql += " AND p.work_date=?"; args.append(q["date"][0])
                sql += " ORDER BY p.work_date DESC, e.name LIMIT 500"
                rows = [dict(r) for r in self.con.execute(sql, args)]
                return self._json(200, {"count": len(rows), "records": rows})

            return self._json(404, {"error": "not found"})
        except Exception as e:
            return self._json(500, {"error": str(e)})


# -------------------------------------------------------------------- main

def poll_cycle(con, device_id=None):
    for r in sync_all(con, device_id):
        tag = "OK " if r["ok"] else "ERR"
        print(f"[{now_str()}] {tag} {r['device']}: {r.get('inserted', 0)} new punch(es)"
              + (f" — {r['error']}" if not r["ok"] else ""), flush=True)


def main():
    global DB_PATH
    ap = argparse.ArgumentParser(description="ZKTeco bridge for Hospital HMS")
    ap.add_argument("--db", default=DB_PATH)
    ap.add_argument("--port", type=int, default=8090, help="REST API port")
    ap.add_argument("--interval", type=int, default=300, help="poll interval seconds (default 300 = 5 min)")
    ap.add_argument("--once", action="store_true", help="single poll cycle then exit")
    ap.add_argument("--device", type=int, help="sync only this device id")
    ap.add_argument("--no-api", action="store_true", help="disable REST API")
    args = ap.parse_args()

    DB_PATH = args.db

    if not HAVE_PYZK:
        print("WARNING: pyzk not importable — real devices unavailable, simulator devices still work", flush=True)

    con = db()
    con.execute("""CREATE TABLE IF NOT EXISTS attendance_processed (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        device_id INTEGER, employee_id INTEGER, zk_user_id TEXT, work_date DATE,
        check_in TEXT, check_out TEXT, working_hours REAL, late_minutes INTEGER DEFAULT 0,
        overtime_hours REAL DEFAULT 0, status TEXT DEFAULT 'present',
        processed_at TEXT, created_at TEXT, updated_at TEXT)""")

    if not args.no_api:
        ApiHandler.con = db()
        srv = ThreadingHTTPServer(("127.0.0.1", args.port), ApiHandler)
        threading.Thread(target=srv.serve_forever, daemon=True).start()
        print(f"[{now_str()}] REST API on http://127.0.0.1:{args.port}", flush=True)

    if args.once:
        poll_cycle(con, args.device)
        return

    print(f"[{now_str()}] Daemon started — polling every {args.interval}s", flush=True)
    while True:
        try:
            poll_cycle(con, args.device)
        except Exception:
            traceback.print_exc()
        time.sleep(args.interval)


if __name__ == "__main__":
    main()
