# Database backup and restore

Backups contain account details, employee information, and password hashes. Keep them private, store them outside the repository, and do not send them through chat or commit them.

## Back up the XAMPP database

Keep XAMPP MySQL running. In phpMyAdmin, select `cdo_vamsystem`, choose **Export**, select **SQL**, and save the file to a private backup location.

On macOS XAMPP, the command-line equivalent is:

```sh
umask 077
/Applications/XAMPP/xamppfiles/bin/mysqldump \
  --single-transaction --skip-lock-tables \
  --host=127.0.0.1 --port=3306 --user=root \
  cdo_vamsystem > "$HOME/cdo_vamsystem-backup.sql"
```

On Windows XAMPP, run from PowerShell after choosing a private destination:

```powershell
& "C:\xampp\mysql\bin\mysqldump.exe" --single-transaction --skip-lock-tables --host=127.0.0.1 --port=3306 --user=root cdo_vamsystem > "$HOME\cdo_vamsystem-backup.sql"
```

If the database user has a password, let the client prompt for it rather than placing the password in the command.

## Restore a complete backup

1. Start XAMPP MySQL.
2. In phpMyAdmin, select or create the `cdo_vamsystem` database.
3. Use **Import** and select the SQL backup. Importing replaces table contents included in that dump; confirm the target database is correct first.
4. From the project directory, run `php artisan migrate --force` to apply migrations created after the backup.
5. Verify the tables in phpMyAdmin and run `php artisan test --compact`.

The migration `restore_missing_application_tables` repairs missing domain tables without dropping recovered tables or their data. Its rollback intentionally preserves recovered tables.

## Production database credentials

Do not use the local XAMPP `root` account or a blank password in production. Create a dedicated database and restricted database user, keep credentials in the deployment platform's secret store or an untracked `.env`, set `APP_DEBUG=false`, and configure an SMTP mailer so email-change confirmation links reach users. Never commit production credentials.
