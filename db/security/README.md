# Database accounts

Owner: Peijie Ma. Apply these accounts on the host's database after importing the schema, seed data and advanced SQL.

1. From the repo root, run `php db/security/prepare_grants.php`. On Windows use `C:\xampp\php\php.exe db/security/prepare_grants.php`.
2. The helper makes `db/security/grants.local.sql` with a different random password for each account. This file matches the existing `*.local.sql` Git ignore rule. Do not send it in the group chat or commit it.
3. In Git Bash, import it with `C:/xampp/mysql/bin/mysql.exe -h localhost -u root -p < db/security/grants.local.sql`. On macOS, use the XAMPP mysql client at its installed path. The client prompts for the administrator's password.
4. Open the local file privately to get the `climb_app` password. In the host's root `.env`, set `DB_HOST=localhost`, `DB_NAME=climb_logger`, `APP_DB_USER=climb_app`, and `APP_DB_PASSWORD` to that password. Set `DB_PORT` to the host's MySQL port. Alex's `app/config.php` uses these `APP_DB_*` values for the app; keep `DB_USER` and `DB_PASSWORD` as the administrator credentials used by `db/reset.sh`. Keep MySQL on the same laptop as Apache.
5. Start the app and confirm it can read and write records. As `climb_app`, `CREATE TABLE` and `GRANT` must fail. `SHOW GRANTS FOR CURRENT_USER` shows its permissions (and may show password hashes, so do not post its raw output).

`grants.sql` is the versioned template. Its bare `{{...}}` tokens deliberately make direct import fail rather than create accounts with public placeholder passwords. Use the prepared local file. The helper refuses to overwrite an existing file so it does not accidentally rotate passwords. Reimporting the same prepared file reapplies the same passwords and permissions.

The app account has SELECT, INSERT, UPDATE and DELETE on the eleven named tables. It has no DDL or GRANT OPTION. Each developer has a separate account, SELECT on the shared database, and INSERT/UPDATE/DELETE only on their own tables. Table creation and database resets remain administrator tasks. Existing triggers and CHECKs still run when an app account writes data.

These statements change only the five dedicated `climb_*` accounts. They do not change `root`. Accounts are restricted to `localhost`; ngrok exposes the web app, not the MySQL port. A pre-existing account must not have roles assigned outside this script.

Local integration was verified on November 25, 2026, using Alex's real login and shared skeleton with `APP_DB_USER=climb_app`. The local preview uses an isolated database on port 13369; that port is a development setting, not a requirement for the host.
