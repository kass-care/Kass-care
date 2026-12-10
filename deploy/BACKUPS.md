# KassCare backups

| What | When | Where |
|---|---|---|
| Laravel backup (database + files), `php artisan backup:run` | every night 02:00 | on the server, `storage/app/private/` |
| Off-site copy, `deploy/offsite-backup.sh` | every night 03:30 | the `offsite` rclone remote |
| Supabase's own backups | daily | Supabase dashboard > Database > Backups |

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
