#!/usr/bin/env bash
# KassCare: one-time setup of encrypted, off-site nightly backups.
#
# Before running: in DigitalOcean create a Space (Spaces Object Storage),
# private, e.g. "kasscare-backups", and a Spaces access key (Settings > API >
# Spaces Keys). Then on the server:   bash deploy/setup-offsite.sh
#
# What it does:
#   1. makes sure backups are encrypted (creates a backup password if missing)
#   2. installs rclone and connects it to your Space (keys typed hidden)
#   3. adds the nightly off-site copy (03:30 server time) to cron
#   4. makes a backup now and copies it off-site, to prove it works
set -euo pipefail
APP_DIR="/var/www/kasscare"
cd "$APP_DIR"

echo "== 1. Backup encryption"
if grep -q '^BACKUP_ARCHIVE_PASSWORD=.\+' .env; then
  echo "Backups are already encrypted."
else
  PW="$(openssl rand -base64 30 | tr -d '/+=' | cut -c1-32)"
  echo "BACKUP_ARCHIVE_PASSWORD=$PW" >> .env
  umask 077
  echo "$PW" > /root/KASSCARE-BACKUP-PASSWORD.txt
  echo "A backup password was created and saved in /root/KASSCARE-BACKUP-PASSWORD.txt"
  echo "IMPORTANT: copy it into your password manager (do not photograph it)."
  echo "Without it, a backup cannot be opened."
  php artisan config:cache >/dev/null
fi

echo "== 2. Connect to your DigitalOcean Space"
command -v rclone >/dev/null || { apt-get update -qq && apt-get install -y -qq rclone; }
read -r -p "Space region (for example nyc3, sfo3): " REGION
read -r -p "Space name (for example kasscare-backups): " BUCKET
read -r -p "Spaces access key: " KEY
read -r -s -p "Spaces secret key (hidden): " SECRET; echo
rclone config create offsite s3 provider=DigitalOcean env_auth=false \
  access_key_id="$KEY" secret_access_key="$SECRET" \
  endpoint="${REGION}.digitaloceanspaces.com" acl=private --non-interactive >/dev/null
unset SECRET
rclone lsd "offsite:${BUCKET}" >/dev/null 2>&1 || rclone mkdir "offsite:${BUCKET}"
echo "Connected to ${BUCKET} in ${REGION}."

echo "== 3. Nightly off-site copy"
chmod +x deploy/offsite-backup.sh
LINE="30 3 * * * OFFSITE_BUCKET=${BUCKET} ${APP_DIR}/deploy/offsite-backup.sh"
( crontab -l 2>/dev/null | grep -v 'offsite-backup.sh' ; echo "$LINE" ) | crontab -
echo "Added to cron: $LINE"

echo "== 4. Test: backup now and copy it off-site"
php artisan backup:run --only-db
OFFSITE_BUCKET="${BUCKET}" deploy/offsite-backup.sh
tail -n 3 /var/log/kasscare-offsite-backup.log
php artisan kasscare:health --email || true
echo "Done. You will get a health email every Monday, and any day something is wrong."
