#!/bin/sh
# ZKTeco bridge daemon: polls all enabled devices every 5 min + REST API on :8090
# Run in a terminal and leave it open (no systemd/cron in this environment).
exec python3 "$(dirname "$0")/zk_service.py" --interval 300 --port 8090
