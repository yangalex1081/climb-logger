# Peijie Ma Milestone 4 report draft

## Section 2a Where the database is hosted

The planned shared database is MariaDB provided by XAMPP on the host teammate's laptop. Apache runs the PHP application on the same laptop. Users access the application through the host's ngrok URL, and the application connects to the local database. MySQL is not opened directly to the Internet. Everyone's app requests therefore use the same database, while developers can keep separate local copies for development.

The host teammate and final public application URL still need to be confirmed. This paragraph describes the agreed deployment plan, not a completed shared-host test.

## Section 3 Database level security

The application connects as `climb_app`, not root. In `db/security/grants.sql`, this account receives SELECT, INSERT, UPDATE and DELETE on the eleven project tables. It does not receive CREATE, ALTER, DROP or GRANT OPTION. An administrator uses a separate account to build the schema, import seed data and apply the grants.

Each developer also has a separate local account: `climb_alex`, `climb_chenyue`, `climb_peijie` and `climb_kushaal`. Developers can read shared project data, but can insert, update and delete only their own tables. Peijie's account can write LOCATION, PROBLEM, TAG and PROBLEM_TAG; it cannot update another member's USER table or alter the schema. All five accounts are restricted to localhost.

The versioned grants file contains replacement tokens rather than real passwords. The host runs `php db/security/prepare_grants.php` to create a private `grants.local.sql` with five different random passwords, then imports that local file as an administrator. The existing Git ignore rule excludes `*.local.sql`. The app's password stays in the host's untracked `.env` as `APP_DB_PASSWORD`, with `APP_DB_USER=climb_app`. The separate `DB_USER` and `DB_PASSWORD` values remain available to the administrator's reset script. The preparation helper will not overwrite an existing password file.

These permissions were tested on a separate local MariaDB server. The application account could retrieve and change records, while CREATE TABLE and GRANT were rejected. The developer account could change its owned location data but could not change USER or run ALTER TABLE. The prepared grants file could be imported twice without errors. Applying the grants and verifying the app on the final host remain deployment steps.

## Section 2d Advanced SQL used by the locations and problems pages

My pages use the three CHECK constraints in `db/advanced/peijie.sql`. The location form writes LocationType, the problem form writes Style, and the SetDate and RemovedDate inputs reach the date-order CHECK. A rejected write stays on the form and displays the database's error message. For example, submitting a removal date earlier than the set date produced the `chk_problem_dates` error and did not save the problem. Invalid location types and problem styles were rejected by `chk_location_type` and `chk_problem_style`.

Saving a problem and its tags happens in one transaction. If any tag link fails, the problem and all its new links are rolled back. This prevents a partly saved form. The problem form uses this catch block:

```php
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $error = loc_database_error($e);
}
```

The helper uses Alex's shared database-error function. It displays a readable explanation of a rejected write, including the CHECK constraint name, and the page escapes it before display. With `APP_DEBUG=0`, it does not expose SQL connection details or a stack trace:

```php
function loc_database_error(PDOException $error): string
{
    return db_error_message($error);
}

// In the form: loc_error($error) calls the shared escaped form_error().
```

Source files: `app/locations/_form.php`, `app/problems/_form.php` and `app/locations/_common.php`. Search and filter queries and the CRUD examples are in `db/queries/peijie.sql`.

Validation on November 25, 2026 used PHP 8.2.12, MariaDB 10.4.32, all team schema/seed/advanced files, and Alex's actual login, database, CSRF, error and layout helpers. All 54 integration checks passed with the limited app account. Thirteen additional browser views covered phone and desktop sizes, dark mode and the shared Problems navigation without horizontal overflow or JavaScript errors. The real `db/reset.sh` also completed successfully against the separate local database. The final shared-host concurrency test is still a team deployment task.
