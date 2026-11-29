# Climb Logger -- Web App

The Milestone 4 app. **Platform: mobile-first web app** (decided in Milestone 2). **Stack: PHP 8 + PDO, served by XAMPP's Apache, plain HTML/CSS/JS** — to be confirmed in the group chat on Tue Nov 24. All four of us already run XAMPP, the course's hosting guide is written for Apache + ngrok, and PHP's `password_hash` / `$_SESSION` cover the security requirements with no extra tooling. **Hosting:** one teammate's laptop runs the app and the single shared database, and shares the app with `ngrok http 80`. **Kushaal is the host.** See [`../docs/ui.md`](../docs/ui.md) for the screens, Figma links, navigation and validation rules, and the [Milestone 4 section of the main README](../README.md#milestone-4--final-deliverable) for who does what and when.

## Status

**The skeleton is in.** Log in, Sign up, Log out, More, Profile (read-only) and My Gear (read-only) work. At the skeleton's Nov 24 release, the other folders contained **placeholder pages** with example queries — replace your own with real screens. Seed users log in with the demo password `climb123`.

**`USER` has a new `PasswordHash` column** (bcrypt, from PHP's `password_hash()`), and USER, GEAR and USER_GEAR IDs are now `AUTO_INCREMENT`. `git pull && ./db/reset.sh` before you start.

**Locations and problems (Nov 25)**

`locations/` and `problems/` use the shared login, layout and database helpers. Both modules support viewing, adding, updating and deleting records. The locations list supports name search and type filtering. The location detail page supports problem filters, and problem forms let users manage shared tags. See the [locations and problems guide](locations/README.md) for routes and local test results, and the [database accounts guide](../db/security/README.md) for host setup. Session creation and detail links become available when Chenyue's pages are in place.

## Layout and ownership

Each person owns their folders. Only edit your own — same rule as `db/`. Shared files (`index.php`, `config.php`, `includes/`, `assets/`) are Alex's; if you need something changed there, ask.

```
app/
  index.php              <- sends you to home/ if logged in, else to accounts/login.php   (Alex)
  config.php             <- reads ../.env; nothing else touches credentials               (Alex)
  .htaccess              <- no folder listings, never serve dotfiles or includes/          (Alex)
  includes/
    bootstrap.php        <- the ONE file every page requires; loads everything below       (Alex)
    helpers.php          <- url(), redirect(), e(), post(), flash(), csrf_*(), db_error_message()  (Alex)
    db.php               <- db(): one PDO connection, exceptions on, real prepared statements      (Alex)
    auth.php             <- require_login(), current_user_id(), current_user(), log_in(), log_out() (Alex)
    layout.php           <- page_start($title, $tab) / page_end(): header, tab bar, flash msgs      (Alex)
  assets/
    style.css, app.js    <- shared mobile-first styles; data-confirm="…" on delete forms   (Alex)
  accounts/              <- login, signup, logout, more, profile, profile_edit             (Alex)
  gear/                  <- index (My Gear), add, retire                                  (Alex)
  sessions/              <- index (history, sort, CSV export), new, detail, attempt_add, attempt_delete  (Chenyue)
  locations/             <- index (search + type filter), detail, add, edit, delete        (Peijie)
  problems/              <- detail, add, edit, delete, tags                                (Peijie)
  home/                  <- index (dashboard), trends                                     (Kushaal)
  goals/                 <- index, add, edit                                              (Kushaal)
```

Tab bar: **Home · Sessions · Problems · Goals · More** (More holds Profile, My Gear, Progress trends and Log out). Log in and Sign up have no tab bar.

## Running it

1. Start **Apache** and **MySQL** in XAMPP (XAMPP Manager → *Manage Servers* on macOS).
2. Put the app under Apache's document root. macOS, from the repo root: `ln -s "$(pwd)/app" /Applications/XAMPP/xamppfiles/htdocs/climb`. Windows, Command Prompt as administrator: `mklink /D C:\xampp\htdocs\climb "C:\path\to\climb-logger\app"`.
   The course guide says to *copy* the project into `htdocs`. **Link `app/` instead, don't copy:** the link stays in step with `git pull`, and it keeps `.env` (in the repo root) outside the folder Apache serves. Copying the whole repo into `htdocs` would publish your database password at `/climb-logger/.env`.
   **macOS: "Access forbidden" at `/climb/`?** XAMPP's Apache runs as the user `daemon`, which macOS keeps out of your home folder. Run `sudo nano /Applications/XAMPP/xamppfiles/etc/httpd.conf`, change `User daemon` to `User <your macOS username>`, save, then `sudo /Applications/XAMPP/xamppfiles/xampp restartapache`.
3. `cp .env.example .env` in the repo root and fill it in. Everyone points at their own local XAMPP database. Leave `APP_DB_USER` blank and the app uses `DB_USER`. The host sets `APP_DB_USER` / `APP_DB_PASSWORD` to the `climb_app` account after importing the private grants file (keeping `DB_USER=root` for `reset.sh`), and sets `APP_DEBUG=0` so visitors never see raw SQL error details. See the next step for generating the private file.
4. `./db/reset.sh`.
   Host: after this import, run `php db/security/prepare_grants.php` from the repo root and import the generated, gitignored `db/security/grants.local.sql` as an administrator. `grants.sql` is a template with replacement tokens, so do not import it directly. Reuse an existing private file instead of regenerating passwords. Full commands are in [`../db/security/README.md`](../db/security/README.md).
5. Open <http://localhost/climb/>. Log in as any seed user — for example `yangalex` — with the demo password `climb123`.

No Apache? `/Applications/XAMPP/xamppfiles/bin/php -S localhost:8000 -t app` from the repo root and open <http://localhost:8000/>. Fine for development; the shared link needs Apache on port 80.

### Sharing it (host only)

1. Do steps 1–5 above, with `APP_DB_USER` on the `climb_app` account and `APP_DEBUG=0` in `.env`.
2. Install ngrok from <https://ngrok.com> and sign in once with the auth token from its dashboard.
3. `ngrok http 80`, then share the `https://….ngrok…` link it prints, adding `/climb/` on the end.
4. Anyone, anywhere, can now use the app — every one of them reads and writes the host's single database. The free link changes every time ngrok restarts, so post the new one each time.
5. When done, stop ngrok and Apache (course guide, step 7).

## Rules for every page

Every page starts like this (copy your placeholder page — it already does):

```php
<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$userId = require_login();          // sends logged-out visitors to Log in

$st = db()->prepare('SELECT … FROM `SESSION` WHERE UserID = ? AND SessionID = ?');
$st->execute([$userId, (int) ($_GET['id'] ?? 0)]);
$row = $st->fetch();                // or ->fetchAll()

page_start('Session Detail', 'sessions');   // tab: home | sessions | problems | goals | more
?>
<p><?= e($row['SessionNotes']) ?></p>
<?php page_end(); ?>
```

A form that saves something:

```php
$error = null;
if (is_post()) {
    csrf_check();                                    // first line of every POST
    try {
        $st = db()->prepare('INSERT INTO GOAL (UserID, GradeID, …) VALUES (?, ?, …)');
        $st->execute([$userId, (int) post('grade'), …]);
        flash('success', 'Goal saved.');
        redirect('goals/');
    } catch (PDOException $e) {
        $error = db_error_message($e);               // shows the trigger's own message
    }
}
page_start('Create goal', 'goals');
form_error($error);
?>
<form method="post" class="card">
    <?= csrf_field() ?>
    …
</form>
```

- `require_login()` at the top of every page except login and signup. It returns the logged-in `UserID`.
- Every query that touches a user's data has `WHERE UserID = ?` bound to that ID. Never trust an ID from the URL on its own — join it back to the logged-in user, so one climber cannot open another climber's session by changing a number.
- Prepared statements only. No SQL built from strings, ever.
- `e()` around every value you print, so a climber's notes cannot inject HTML or script.
- Every `<form method="post">` prints `csrf_field()`, and the page handling it calls `csrf_check()` first. Delete forms add `data-confirm="Delete this …?"`.
- Wrap writes in `try { ... } catch (PDOException $e) { $error = db_error_message($e); }`. It shows our triggers' own messages (SQLSTATE `45000`) and turns CHECK, UNIQUE and foreign-key errors into plain sentences — show it on the form, do not crash. Those catches are the code snippets for report section 2d.
- New rows: leave the ID column out of the `INSERT` and use `db()->lastInsertId()`. That needs `AUTO_INCREMENT` on the ID — LOCATION, PROBLEM, TAG, GRADE, GOAL, USER, GEAR and USER_GEAR have it; **SESSION and ATTEMPT do not yet (Chenyue)**.
- A session and its first attempt, and any other multi-row save, go in one transaction (`db()->beginTransaction()` … `db()->commit()`, with `db()->rollBack()` in the `catch`), so rule 6 holds.
- Queries come from `db/queries/<you>.sql` — copy them in, bind parameters, and keep the two in sync. A query the app needs that is not in your queries file yet goes there first.
- Dates are `YYYY-MM-DD` (`<input type="date">` already sends that). Optional fields send `NULL`, not `''`.
- Credentials live only in `../.env`. A password in a `.php` file is a bug.
