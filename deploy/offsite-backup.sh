#!/usr/bin/env bash
# KassCare: copy the nightly backups to off-site storage.
#
# The backups are made by Laravel at 02:00 (php artisan backup:run) and, once
# BACKUP_ARCHIVE_PASSWORD is set in .env, are password-encrypted (AES-256).
# This script copies them to the "offsite" rclone remote and removes off-site
# copies older than 90 days. Set up once (see deploy/BACKUPS.md), then cron
# runs it every night at 03:30.
set -euo pipefail

APP_DIR="/var/www/kasscare"
BACKUP_DIR="$APP_DIR/storage/app/private"
REMOTE="offsite:${OFFSITE_BUCKET:-kasscare-backups}/kasscare"
LOG="/var/log/kasscare-offsite-backup.log"

{
  echo "=== $(date -u +'%Y-%m-%d %H:%M:%S UTC') off-site backup ==="
  # Only the backup archives (zip files), never the app or its .env.
  rclone copy "$BACKUP_DIR" "$REMOTE" --include "*.zip" --log-level NOTICE
  rclone delete "$REMOTE" --min-age 90d --include "*.zip" --log-level NOTICE
  echo "OK: $(rclone lsf "$REMOTE" --include '*.zip' --recursive | wc -l) backup file(s) off-site"
} >> "$LOG" 2>&1
