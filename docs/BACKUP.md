# Backup and restore

Two scripts cover Phase 7's "daily backup" and "test a restore on a second
machine" items:

- `scripts/backup.sh` — dump the database (SQLite or MySQL/MariaDB).
- `scripts/restore.sh` — restore a dump produced by `backup.sh`.

Both read the database settings from `.env`, so they follow whatever the app
is configured to use.

## What gets backed up

- The **database only** (the `.sqlite` file or a `mysqldump` `.sql` file).
- Not backed up: `.env` (contains secrets — store a copy separately),
  `storage/app/**` uploads (copy the folder if the clinic uses any),
  `public/build/**` (rebuild with `npm run build`).

## Daily backup

Run manually:

```bash
scripts/backup.sh --dest /mnt/usb/clinic-backups --keep 14