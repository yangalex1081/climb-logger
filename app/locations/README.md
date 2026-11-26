# Peijie's locations and problems pages

Owner: Peijie Ma (pm3688). These pages use plain PHP, PDO and HTML forms.

These pages load Alex's `includes/bootstrap.php` and use the real `require_login()`, `current_user_id()`, `db()`, CSRF and database-error helpers. They use `page_start($title, 'problems')` and `page_end()` for the shared layout and bottom navigation. Local integration with the shared skeleton at commit `9d26e1b` was completed on November 25, 2026. There is no replacement login or database configuration in this area.

## Pages

- `locations/index.php`: search names and filter by gym/outdoor crag.
- `locations/detail.php?id=1`: location details and problem filters for name, style, grade, tag and current/all availability.
- `locations/add.php`, `edit.php?id=1`, `delete.php?id=1`: create, update and confirm deletion of a location.
- `problems/detail.php?id=1`: problem details, tags and only the logged-in user's attempts.
- `problems/add.php?location_id=1`, `edit.php?id=1`, `delete.php?id=1`: problem forms and deletion.
- `problems/tags.php`: create, rename or delete shared tags. Open it from a problem form's Manage shared tags link.

The shared Problems tab links to `locations/index.php`. When Chenyue's `sessions/new.php` exists, a problem's Log an attempt link passes `location_id` and `problem_id`; that page needs to read those optional values. Until then, the page links to the working Sessions list and explains that new session logging is not available yet. Attempt rows link to `sessions/detail.php?id=...` only when that page exists; otherwise they display the history without a broken link.

## Save and delete behaviour

All writes use POST with a session CSRF token. Queries use prepared parameters. Text is escaped when displayed. Multi-row problem/tag saves and deletes use a transaction. The form shows the database's CHECK, UNIQUE, trigger or foreign-key error without showing a stack trace; it retains the entered values.

Locations and problems are shared records and have no creator UserID in the schema. Personal attempt history is different: its query always binds `current_user_id()`. Grades are selected from the shared GRADE table and checked against the selected style.

An unused location can be deleted. Foreign keys block deletion if it has problems or sessions. A problem with historical attempts cannot be deleted; set its RemovedDate instead. If a problem deletion fails, its tag links are rolled back too. Editing cannot move an attempted problem to another location or set a removal date earlier than an existing attempt. Tags in use cannot be deleted; remove their problem links first if that is intended.

## Validation completed on November 25, 2026

PHP 8.2.12 and a separate local MariaDB 10.4.32 server were used. The real `db/reset.sh` imported all schema, seed and advanced files without errors. All 54 integration checks passed with Alex's actual shared files, real login and the limited `climb_app` database account. The test runner and its temporary data are outside this repository.

Checks covered search/filter combinations, CRUD on all four owned tables, empty results, CHECK/FK/UNIQUE error display, rollback of a failed problem/tag save, historical-data protection, CSRF rejection, escaped HTML, bound search values, two-user history isolation, and the database accounts' allowed/denied operations. Thirteen browser views also passed at phone and desktop sizes, including dark mode: no horizontal overflow, JavaScript errors or duplicated main content, and the Problems tab was active. This does not replace the group's final shared-host or simultaneous-user test.

The final README audit also passed all 37 checks for the real login, active Problems tab, missing/incorrect/array-shaped CSRF tokens on every write route, normal validation with a valid token, limited-account configuration and ignored secret files. The audit did not reset the database or submit valid writes; all four owned table counts stayed unchanged. All 14 PHP files in the locations, problems and security folders passed syntax checks.

## Local preview

The current preview is `http://127.0.0.1:18087/locations/`. Use the seeded demo account `yangalex` / `climb123`; the real login page opens first if needed. It serves this repository's `app` folder and uses the separate local database on port 13369, not the normal XAMPP database on port 3306. The `.env` contains `APP_DB_USER` and `APP_DB_PASSWORD` for the limited app account and is ignored by Git.

The preview and database processes must remain running. After a restart, start the database and PHP server again using the local setup; the general XAMPP setup is in `app/README.md`. Before deployment, the host still needs to configure their own private `.env`, apply the grants and run the team's shared-host tests.
