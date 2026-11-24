# Climb Logger -- Web App

The Milestone 4 app. **Platform: mobile-first web app** (decided in Milestone 2). **Stack: PHP 8 + PDO, served by XAMPP's Apache, plain HTML/CSS/JS** — to be confirmed in the group chat on Tue Nov 24. All four of us already run XAMPP, the course's hosting guide is written for Apache + ngrok, and PHP's `password_hash` / `$_SESSION` cover the security requirements with no extra tooling. **Hosting:** one teammate's laptop runs the app and the single shared database, and shares the app with `ngrok http 80`; who that is is still open. See [`../docs/ui.md`](../docs/ui.md) for the screens, Figma links, navigation and validation rules, and the [Milestone 4 section of the main README](../README.md#milestone-4--final-deliverable) for who does what and when.

## Status (Nov 24)

Nothing is built yet. Alex pushes the skeleton on **Tue Nov 24**; do not start your folder before it lands, or you will build against a layout that changes under you.

## Layout and ownership

Each person owns their folders. Only edit your own — same rule as `db/`. Shared files (`index.php`, `config.php`, `includes/`, `assets/`) are Alex's; if you need something changed there, ask.

```
app/
  index.php              <- sends you to home/ if logged in, else to accounts/login.php   (Alex)
  config.php             <- reads ../.env; nothing else touches credentials               (Alex)
  includes/
    db.php               <- one PDO connection, exceptions on, prepared statements only   (Alex)
    auth.php             <- require_login(), current_user_id(), login(), logout()         (Alex)
    layout.php           <- page_start($title) / page_end(): header, tab bar, flash msgs  (Alex)
  assets/
    style.css, app.js    <- shared mobile-first styles and the little JS we need          (Alex)
  accounts/              <- login, signup, logout, profile, profile_edit                  (Alex)
  gear/                  <- index (My Gear), add, retire                                  (Alex)
  sessions/              <- index (history, sort, CSV export), new, detail, attempt_add, attempt_delete  (Chenyue)
  locations/             <- index (search + type filter), detail, add                     (Peijie)
  problems/              <- detail, add, edit                                             (Peijie)
  home/                  <- index (dashboard), trends                                     (Kushaal)
  goals/                 <- index, add, edit                                              (Kushaal)
```

Tab bar: **Home · Sessions · Problems · Goals · More** (More holds Profile, My Gear, Progress trends and Log out). Log in and Sign up have no tab bar.

## Running it

1. Start **Apache** and **MySQL** in XAMPP (XAMPP Manager → *Manage Servers* on macOS).
2. Put the app under Apache's document root. macOS, from the repo root: `ln -s "$(pwd)/app" /Applications/XAMPP/xamppfiles/htdocs/climb`. Windows, Command Prompt as administrator: `mklink /D C:\xampp\htdocs\climb "C:\path\to\climb-logger\app"`.
   The course guide says to *copy* the project into `htdocs`; the link does the same job and keeps it in step with `git pull`, so you never copy again. Copying also works.
3. `cp .env.example .env` in the repo root and fill it in. Everyone points at their own local XAMPP database. The host switches `DB_USER` / `DB_PASSWORD` to the `climb_app` account once `db/security/grants.sql` is applied.
4. `./db/reset.sh`.
5. Open <http://localhost/climb/>. Log in as any seed user — for example `yangalex` — with the demo password `climb123`.

No Apache? `/Applications/XAMPP/xamppfiles/bin/php -S localhost:8000 -t app` from the repo root and open <http://localhost:8000/>. Fine for development; the shared link needs Apache on port 80.

### Sharing it (host only)

1. Do steps 1–5 above, with `.env` on the `climb_app` account.
2. Install ngrok from <https://ngrok.com> and sign in once with the auth token from its dashboard.
3. `ngrok http 80`, then share the `https://….ngrok…` link it prints, adding `/climb/` on the end.
4. Anyone, anywhere, can now use the app — every one of them reads and writes the host's single database. The free link changes every time ngrok restarts, so post the new one each time.
5. When done, stop ngrok and Apache (course guide, step 7).

## Rules for every page

- `require_once __DIR__ . '/../includes/auth.php'; require_login();` at the top of every page except login and signup. It redirects to the login page when nobody is signed in.
- Every query that touches a user's data has `WHERE UserID = ?` bound to `current_user_id()`. Never trust an ID from the URL on its own — join it back to the logged-in user, so one climber cannot open another climber's session by changing a number.
- Prepared statements only. No SQL built from strings, ever.
- Wrap writes in `try { ... } catch (PDOException $e)`. SQLSTATE `45000` is one of our triggers refusing the row and `23000` is a CHECK, UNIQUE or foreign key — show the message on the form, do not crash. Those catches are the code snippets for report section 2d.
- A session and its first attempt, and any other multi-row save, go in one transaction (`$pdo->beginTransaction()` … `commit()`), so rule 6 holds.
- Queries come from `db/queries/<you>.sql` — copy them in, bind parameters, and keep the two in sync. A query the app needs that is not in your queries file yet goes there first.
- Dates are `YYYY-MM-DD` (`<input type="date">` already sends that). Optional fields send `NULL`, not `''`.
- Credentials live only in `../.env`. A password in a `.php` file is a bug.
