<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Financial Daybook</title>
<style>
    * { box-sizing:border-box; }
    body { font-family: 'Segoe UI', system-ui, Arial, sans-serif; max-width:980px; margin:24px auto; color:#1e293b; font-size:13px; background:#f8fafc; }
    .sheet { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:28px 32px; box-shadow:0 1px 4px rgba(15,23,42,.06); }
    .head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:3px solid #0f766e; padding-bottom:14px; margin-bottom:18px; }
    .head h1 { font-size:20px; color:#0f766e; margin:0; letter-spacing:.5px; }
    .head .sub { color:#64748b; font-size:12px; margin-top:4px; }
    .head .meta { text-align:right; font-size:11px; color:#64748b; line-height:1.6; }
    .net { text-align:center; font-size:22px; font-weight:800; margin:22px 0; padding:14px; border-radius:10px; letter-spacing:.5px; }
    .net.pos { background:#dcfce7; color:#166534; border:1px solid #86efac; }
    .net.neg { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
    .card { border:1px solid #e2e8f0; border-radius:10px; padding:16px 18px; margin-bottom:16px; background:#fff; }
    .card h2 { font-size:13px; text-transform:uppercase; letter-spacing:.08em; color:#0f766e; margin:0 0 12px; padding-bottom:8px; border-bottom:2px solid #ccfbf1; }
    table { width:100%; border-collapse:collapse; }
    th, td { padding:8px 10px; text-align:left; border-bottom:1px solid #e2e8f0; }
    th { background:#f0fdfa; color:#475569; font-size:11px; text-transform:uppercase; letter-spacing:.05em; border-bottom:2px solid #99f6e4; }
    tr:last-child td { border-bottom:none; }
    td.num, th.num { text-align:right; font-variant-numeric:tabular-nums; }
    .totals td { font-weight:700; background:#f8fafc; border-top:2px solid #cbd5e1; }
    .neg-amt { color:#dc2626; }
    .filters { display:flex; gap:10px; align-items:center; justify-content:center; margin-bottom:18px; font-size:12px; color:#475569; }
    .filters input { padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; }
    .filters button { padding:8px 20px; background:#0f766e; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600; }
    .note { color:#94a3b8; font-size:11px; margin-top:14px; }
    .no-print { text-align:center; margin-bottom:16px; }
    .no-print button, .no-print a { padding:9px 22px; background:#0f766e; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block; }
    .no-print a { background:#fff; color:#0f766e; border:1px solid #0f766e; margin-left:8px; }
    @media print { body { background:#fff; margin:0; } .sheet { border:none; box-shadow:none; padding:0; } .no-print,.filters { display:none; } }
</style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()">🖨 Print Daybook</button>
    <a href="{{ url()->previous() ?: '/' }}">← Back</a>
</div>
<div class="sheet">
    <div class="head">
        <div>
            <h1>FINANCIAL DAYBOOK</h1>
            <div class="sub">Income · Expense · Net &amp; Closing Balance — {{ $from }} to {{ $to }}</div>
        </div>
        <div class="meta">
            {{ \App\Models\Setting::get('hospital.name','Hospital') }}<br>
            {{ \App\Models\Setting::get('hospital.address','') }}<br>
            Printed: {{ now()->format('d M Y H:i') }}<br>
            By: {{ auth()->user()->name ?? 'Admin' }}
        </div>
    </div>

    <form class="filters" method="GET">
        From <input type="date" name="from" value="{{ $from }}">
        To <input type="date" name="to" value="{{ $to }}">
        <button type="submit">Apply</button>
    </form>

    <div class="card">
        <h2>Income</h2>
        <table>
            <thead><tr><th>A/C Head</th><th class="num">Invoiced</th><th class="num">Discount</th><th class="num">Due</th><th class="num">Received</th></tr></thead>
            <tbody>
            @foreach($income as $row)
            <tr>
                <td>{{ $row['head'] }}</td>
                <td class="num">{{ number_format($row['invoiced'], 2) }}</td>
                <td class="num">{{ number_format($row['discount'], 2) }}</td>
                <td class="num">{{ number_format($row['due'], 2) }}</td>
                <td class="num">{{ number_format($row['received'], 2) }}</td>
            </tr>
            @endforeach
            <tr class="totals">
                <td>TOTAL</td>
                <td class="num">{{ number_format($incomeTotals['invoiced'], 2) }}</td>
                <td class="num">{{ number_format($incomeTotals['discount'], 2) }}</td>
                <td class="num">{{ number_format($incomeTotals['due'], 2) }}</td>
                <td class="num">{{ number_format($incomeTotals['received'], 2) }}</td>
            </tr>
            <tr>
                <td>Refund / Sales Return</td>
                <td class="num">—</td><td class="num">—</td><td class="num">—</td>
                <td class="num neg-amt">{{ number_format(\App\Models\PharmacySale::whereBetween('date',[$from,$to])->where('status','returned')->sum('total'), 2) }}</td>
            </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Expense</h2>
        <table>
            <thead><tr><th>A/C Head</th><th class="num">Bill Amount</th><th class="num">Payable</th><th class="num">Paid</th></tr></thead>
            <tbody>
            @foreach($expenses as $row)
            <tr>
                <td>{{ $row['head'] }}</td>
                <td class="num">{{ number_format($row['bill'], 2) }}</td>
                <td class="num">{{ number_format($row['payable'], 2) }}</td>
                <td class="num">{{ number_format($row['paid'], 2) }}</td>
            </tr>
            @endforeach
            <tr class="totals">
                <td>TOTAL</td>
                <td class="num">{{ number_format($expenseTotal, 2) }}</td>
                <td class="num">{{ number_format($expenseTotal, 2) }}</td>
                <td class="num">{{ number_format($expenseTotal, 2) }}</td>
            </tr>
            </tbody>
        </table>
    </div>

    <div class="net {{ $netBalance >= 0 ? 'pos' : 'neg' }}">
        NET BALANCE: {{ $netBalance >= 0 ? '+' : '' }}{{ number_format($netBalance, 2) }}
    </div>

    <div class="card">
        <h2>Closing Balance / Accounts</h2>
        <table>
            <thead><tr><th>Account</th><th class="num">Balance</th></tr></thead>
            <tbody>
            @forelse($closing as $c)
            <tr><td>{{ $c['head'] }}</td><td class="num">{{ number_format($c['balance'], 2) }}</td></tr>
            @empty
            <tr><td colspan="2" style="color:#94a3b8">No asset accounts configured — add them under Accounts → Account Heads (type: Asset).</td></tr>
            @endforelse
            <tr class="totals"><td>TOTAL BALANCE</td><td class="num">{{ number_format($closing->sum('balance'), 2) }}</td></tr>
            </tbody>
        </table>
        <p class="note">Balance Transfer &amp; Cash Register sections derive from Vouchers (Accounts module) — record receipts/payments there for full reconciliation.</p>
    </div>
</div>
</body>
</html>
