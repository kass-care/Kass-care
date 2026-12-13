# KassCare backups

| What | When | Where |
|---|---|---|
| Laravel backup (database + files), `php artisan backup:run` | every night 02:00 | on the server, `storage/app/private/` |
| Off-site copy, `deploy/offsite-backup.sh` | every night 03:30 | the `offsite` rclone remote |
| Supabase's own backups | daily | Supabase dashboard > Database > Backups |

## Setting up off-site copies (one time)
1. DigitalOcean > Spaces Object Storage > Create a Space: private, name `kasscare-backups`,
   same region as the server if offered (confirm Spaces is covered by the BAA).
2. DigitalOcean > API > Spaces Keys > Generate New Key. Keep the window open.
3. On the server: `cd /var/www/kasscare && bash deploy/setup-offsite.sh`
   It asks for the region, Space name and the two keys (the secret is typed hidden),
   makes a backup, copies it off-site, and emails a health report.

## Monitoring
- Crashes are emailed to ERROR_ALERT_EMAIL (default: BACKUP_NOTIFY_EMAIL), without patient details.
- `php artisan kasscare:health` runs every morning: database, last backup, off-site copy,
  disk space, email settings. It emails only when something is wrong, plus Mondays.
- Uptime: add a free monitor (for example UptimeRobot) for https://app.kasscarehealth.com/up

## Encryption
Set `BACKUP_ARCHIVE_PASSWORD` in `.env` to a long random password.
Backups are then AES-256 encrypted zip files.
Keep the password in a password manager as well, because without it a backup
cannot be opened.

## Restoring
1. Copy the newest zip back from off-site: `rclone copy offsite:<bucket>/kasscare/<file>.zip ~/`
2. Unzip it with the backup password (`7z x file.zip`, it asks for the password).
3. The database dump is inside `db-dumps/`. Restore with `pg_restore` or `psql`
   into the database, after a fresh backup of what is there now.
