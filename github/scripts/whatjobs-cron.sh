#!/bin/bash
# Automatic WhatJobs importer - scheduled via cron (HestiaCP).
# Imports a batch of jobs and honours the admin "WhatJobs auto-sync" toggle
# (via the --respect-setting flag). Manual runs without that flag always import.
#
# Deployed on the server at: /home/NobleX/web/jobkash.com/private/whatjobs-cron.sh
# Cron (user NobleX): 0 * * * *  -> runs at the top of every hour.

set -u

APP="/home/NobleX/web/jobkash.com/public_html"
PHP="/usr/bin/php8.3"
LOG="$APP/storage/logs/whatjobs-cron.log"
COUNT=50
COUNTRY="US"
ATTEMPTS=6

cd "$APP" || exit 1

{
  echo "===== $(date '+%Y-%m-%d %H:%M:%S %Z') ====="
  "$PHP" public/whatjobs-import.php --count="$COUNT" --country="$COUNTRY" --attempts="$ATTEMPTS" --respect-setting
  echo
} >> "$LOG" 2>&1

# Keep the log bounded (retain the last ~2000 lines).
if [ -f "$LOG" ]; then
  tail -n 2000 "$LOG" > "$LOG.tmp" 2>/dev/null && mv "$LOG.tmp" "$LOG"
fi
