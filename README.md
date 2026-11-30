# Climb Logger

A climbing progress tracker, built as our database course project: a MySQL database (hosted locally with XAMPP) plus a **mobile-first web app** on top of it — climbers have their phone with them at the wall, and a browser app needs no app-store install while still working on a laptop for reviewing past sessions (Milestone 2, "Choice of platform").

Climb Logger records who is climbing, where they climb, what they climb, and how each attempt went, so a climber can see their progression over time instead of guessing at it. A climber logs a **session** at a **location** on a given date, and inside that session logs an **attempt** on a specific **problem** — each attempt captures the attempt number and an outcome (flash, send, fall, or project). Problems carry a **grade** (V-scale, YDS, and French), a style, a colour, and descriptive **tags**; climbers also track the **gear** they own and the **goals** they are working toward (for example "send a V6 boulder by March"). This repo is the source of truth for the whole thing: schema, seed data, queries, advanced features, and the app.

## Team

| Name | NetID | Owns in `db/` | Owns in the UI (Milestone 2) |
| --- | --- | --- | --- |
| Alex Yang | way9227 | `01_users_gear` — USER, GEAR, USER_GEAR · `alex.sql` | Log in, Sign up, Profile, Edit profile, My Gear, Add/Retire gear |
| Chenyue Han | ch5085 | `04_sessions_attempts` — SESSION, ATTEMPT · `chenyue.sql` | New Session, Add Attempt, Session Detail, Session History |
| Peijie Ma | pm3688 | `03_locations_problems` — LOCATION, PROBLEM, TAG, PROBLEM_TAG · `peijie.sql` | Locations list, Location Detail, Problem Detail, Add Location, Add/Edit Problem |
| Kushaal Latupalli | krl6958 | `02_grades_goals` — GRADE, GOAL · `kushaal.sql` | Home dashboard, Progress trends, Goals list, Create/Update Goal |

The two columns line up on purpose: each person's screens read and write the tables they own, so you can build your UI against your own tables.

**Where the requirements live:**

- [`docs/schema.md`](docs/schema.md) — the final relational schema and the relationship list. The single source of truth for table and column names.
- [`docs/ui.md`](docs/ui.md) — the Milestone 2 UI design: platform decision, screen ownership, Figma links, and the validation rules the screens assume.
- The business rules below are Milestone 1's, numbered as they are there.

## Layout

```
climb-logger/
  README.md
  .env.example          <- copy to .env and fill in (never commit .env)
  db/
    schema/             <- table definitions
      01_users_gear.sql          USER, GEAR, USER_GEAR            (Alex)
      02_grades_goals.sql        GRADE, GOAL                      (Kushaal)
      03_locations_problems.sql  LOCATION, PROBLEM, TAG, PROBLEM_TAG (Peijie)
      04_sessions_attempts.sql   SESSION, ATTEMPT                 (Chenyue)
    seed/               <- sample rows, same four files and owners
    advanced/           <- triggers / functions / procedures / CHECKs, one per person
    queries/            <- report + app queries, one file per person
    security/           <- GRANT / REVOKE for the app and developer DB accounts (Milestone 4, Peijie)
    backups/            <- generated dumps and COMMANDS.sql (gitignored)
    reset.sh            <- rebuild your local DB from this repo
    export.sh           <- host only: produce the report deliverables
  app/                  <- Milestone 4 web app: PHP 8 + PDO on XAMPP's Apache
    README.md           <- stack, one folder per person, how to run it
  docs/
    schema.md           <- final relational schema + relationship list
    erd.png             <- final ERD, with PasswordHash (built from erd_build.py -> erd.svg)
    screenshots/        <- DESC and SELECT COUNT(*) screenshots for the report
```

Every `.sql` file starts with a comment header (purpose, owner, tables, what it depends on, and the fresh-import reminder); as of Nov 9 all sixteen schema, seed, advanced and query files are written. **All SQL is written by us** — nothing in this repo is generated.

## Environments

There are two kinds of database, and the difference matters:

**Local (everyone).** Each of the four of us runs XAMPP on our own laptop and builds an identical `climb_logger` database straight from this repo with `./db/reset.sh`. Your local DB is **disposable** — it is safe to break, and you can rebuild it from scratch in seconds, as often as you like. Day-to-day work — writing your schema file, testing your queries, developing the app — happens here. If you wreck it, run `reset.sh` and move on.

**Production (host only).** One teammate is the **host**. They run the "production" database on their laptop: the one we take report screenshots from, the one `COMMANDS.sql` is exported from, and the one the demo runs against. It is built the same way, from this repo, so there is nothing special in it — "production" just means *the copy we point at for deliverables*.

Production lives on the host's laptop, so **nobody else connects to it directly** — there is no shared server, and we are not opening MySQL to the network. Everyone else works against their own local DB and shares work by pushing `.sql` files. The only path from your machine into production is: commit → push → host pulls → host runs `reset.sh`.

**Milestone 4 keeps this model.** The final app has to run against **one shared database** that several users hit at the same time — the M4 spec says four synced local copies do not count. The host's laptop is that one database: it runs the app on Apache and the database on MySQL, and shares the app publicly with `ngrok http 80` (the course's XAMPP hosting guide). Everyone who opens the ngrok link — from any browser, laptop or phone — reads and writes the same database at the same time. Your local XAMPP database stays the disposable sandbox you build and test against; nobody connects to the host's MySQL directly. **Kushaal hosts** — see [Host for Milestone 4](#host-for-milestone-4).

## Setup

1. **Install XAMPP** from <https://www.apachefriends.org/>. Take the default install location (`/Applications/XAMPP` on macOS, `C:\xampp` on Windows).
2. **Start MySQL** from the XAMPP control panel (XAMPP Manager → *Manage Servers* on macOS). Also start **Apache** if you need phpMyAdmin or are building the app in PHP.
3. **Set a root password.** XAMPP ships with a blank one, which phpMyAdmin warns about. In phpMyAdmin (<http://localhost/phpmyadmin>) go to *User accounts* → `root`@`localhost` → *Edit privileges* → *Change password*. Then tell phpMyAdmin about it: in `phpMyAdmin/config.inc.php` (`/Applications/XAMPP/xamppfiles/phpmyadmin/config.inc.php` or `C:\xampp\phpMyAdmin\config.inc.php`) set `$cfg['Servers'][$i]['password'] = 'your-password';` — or set `$cfg['Servers'][$i]['auth_type'] = 'cookie';` to get a login prompt. Restart Apache afterwards.
4. **Create your `.env`:**
   ```bash
   cp .env.example .env
   ```
   Fill in `DB_PASSWORD` with the root password you just set. `.env` is gitignored — it is personal, and the passwords do not need to match across the team.
5. **Build the database:**
   ```bash
   ./db/reset.sh
   ```
   That's it — no manual database creation needed. On Windows, run it from **Git Bash** (not CMD or PowerShell).

`reset.sh` finds your XAMPP `mysql` binaries automatically (macOS `/Applications/XAMPP/xamppfiles/bin`, Git Bash `/c/xampp/mysql/bin`, otherwise `PATH`) and prints which one it used. If it cannot find them, set `MYSQL_BIN` in `.env` to the directory that holds `mysql`, `mysqladmin`, and `mysqldump`.

Note: XAMPP's "MySQL" is actually MariaDB. Everything we use works the same, but MariaDB really does enforce `CHECK` constraints (old MySQL 5.x silently ignored them), so test yours — they will reject bad rows.

## The golden rule

> **Never change the database structure by hand in phpMyAdmin.**

Not with the *Structure* tab, not with the designer, not with a one-off `ALTER` you forget about. A hand-made change exists only on your laptop: it is invisible to everyone else, it disappears the next time you run `reset.sh`, and it will not be in the report.

The DB is **built from the files in `db/`**, every time. To change the database:

1. Edit your file in `db/schema/`, `db/seed/`, or `db/advanced/`.
2. Run `./db/reset.sh` and confirm it finishes clean.
3. Commit and push.
4. Everyone else pulls and runs `./db/reset.sh`.

Using phpMyAdmin to *look* at data, run `SELECT`s, or test a query is fine and encouraged. Just never let it be the only place a change exists.

## Workflow before you push

```bash
git pull            # 1. get everyone else's work first
./db/reset.sh       # 2. rebuild from scratch -- must finish with zero errors
                    # 3. run your queries (phpMyAdmin SQL tab, or:)
"$MYSQL_BIN/mysql" -u root -p climb_logger < db/queries/<you>.sql
git add -A && git commit -m "seed: add 12 ATTEMPT rows for sessions 1-8"
git push            # 4. push
```

- **Only edit your own files.** If you need a change in someone else's file, ask them — do not edit it yourself. That is how four people share one repo without constant merge conflicts.
- **Always reset before you push.** "It works in my database" is not the same as "it works from a clean import" — leftover tables hide missing dependencies. `reset.sh` stops at the first file that fails and names it.
- `db/queries/` is deliberately **not** run by `reset.sh`. Those are report/app queries; run them by hand.

### Import order, and why

`reset.sh` imports `db/schema/*.sql` (01 → 04), then `db/seed/*.sql` (01 → 04), then `db/advanced/*.sql`. The reason is **foreign-key parents before children**: a foreign key cannot reference a table that does not exist yet, and a foreign-key *value* cannot reference a row that does not exist yet.

- All of `schema/` before all of `seed/`: a table must exist before it can hold rows.
- Inside `schema/`: `01` has no dependencies (USER and GEAR are pure parents); `02` needs USER (`GOAL.UserID → USER.UserID`); `03` needs GRADE (`PROBLEM.GradeID → GRADE.GradeID`); `04` needs USER, LOCATION, and PROBLEM, so ATTEMPT — the deepest child in the schema — goes last.
- Inside `seed/`, the same chain applies to rows: GOAL rows need USER and GRADE rows, PROBLEM rows need LOCATION and GRADE rows, SESSION rows need USER and LOCATION rows, ATTEMPT rows need SESSION and PROBLEM rows.
- `advanced/` runs last, on a fully populated database. Two consequences: a `CHECK` added there must already be satisfied by every seed row or the `ALTER` fails, and a trigger added there does **not** fire retroactively for rows already inserted.

If an import fails with `errno 150` (cannot add foreign key) or error `1452` (child row has no matching parent), a file ran too early for what it needs.

## Conventions

### Naming

- Table and column names are **exactly** as written in [`docs/schema.md`](docs/schema.md) — no renaming, abbreviating, or pluralising. If a name is wrong, raise it in the group chat, change `docs/schema.md` first, then the code.
- **Table names are UPPERCASE** (`USER`, `PROBLEM_TAG`).
- **Column names are PascalCase** (`UserID`, `SessionDate`, `AttemptNumber`).
- `USER` and `SESSION` are reserved-ish words — backtick them (`` `USER` ``) if you hit a syntax error.

### Engine and charset

- Engine: **InnoDB** (we need real foreign keys; MyISAM ignores them).
- Charset: **utf8mb4**, collation `utf8mb4_general_ci`.
- Declare both **explicitly on every table**. `reset.sh` creates the database with `mysqladmin create`, which uses the server default — so do not rely on the database default matching across our four machines.

### Dates

- All dates are `YYYY-MM-DD` (`DATE` columns), e.g. `2026-03-14`.
- `GOAL.CreatedAt` is the one timestamp — `YYYY-MM-DD HH:MM:SS`.
- "Hasn't happened yet" is `NULL`, not `0000-00-00`: a problem still on the wall has `RemovedDate = NULL`, gear still in use has `RetiredDate = NULL`, an unachieved goal has `AchievedDate = NULL`.

### Seed data

Use **explicit IDs** from these reserved ranges, so the four seed files never collide and foreign keys are predictable. **At least 10 realistic rows per table.**

| Table | ID column | Reserved range | Owner |
| --- | --- | --- | --- |
| USER | UserID | 1–12 | Alex |
| GRADE | GradeID | 1–17 | Kushaal |
| LOCATION | LocationID | 1–10 | Peijie |
| PROBLEM | ProblemID | 1–40 | Peijie |
| TAG | TagID | 1–12 | Peijie |
| GEAR | GearID | 1–15 | Alex |
| USER_GEAR | UserGearID | 1–20 | Alex |
| SESSION | SessionID | 1–30 | Chenyue |
| ATTEMPT | AttemptID | 1–100 | Chenyue |
| GOAL | GoalID | 1–15 | Kushaal |

"Realistic" means real-looking grades, real-sounding gym and problem names, plausible dates, and attempts that tell a story (several falls on a project before the send). PROBLEM_TAG has no surrogate ID — it is a composite key of existing `ProblemID` and `TagID` values.

Four rules bite hardest on the seed data, so check them before you push:

- **Every SESSION needs at least one ATTEMPT** (rule 6). No childless sessions.
- **`AttemptNumber` starts at 1 and is sequential per (Session, Problem)** (rule 9) — three tries on the same problem in one session are 1, 2, 3, not 1, 1, 1 and not 4, 5, 6.
- **An attempt's problem must be at its session's location** (rule 8), and if that problem has a `RemovedDate`, the session must be dated on or before it (rule 15). This is cross-file: Chenyue's sessions and attempts have to line up with Peijie's locations and problems.
- **`GRADE` rows only carry the scales that apply** — a boulder row has a `VScale` and `NULL` for `YDS`/`FrenchGrade`; a route row is the other way round (rule 13).

### Domains and units

Every constrained value in one place. These come from Milestone 1 and were confirmed by the Milestone 2 screens.

| Column | Allowed values |
| --- | --- |
| `LOCATION.LocationType` | `gym`, `outdoor crag` |
| `PROBLEM.Style` | `boulder`, `sport`, `trad` |
| `GOAL.TargetStyle` | `boulder`, `sport`, `trad` |
| `ATTEMPT.Outcome` | `flash`, `send`, `fall`, `project` |
| `GOAL.Status` | `active`, `achieved`, `abandoned` |
| `SESSION.Feeling` | integer 1–5 (1 worst, 5 best) |

- `USER.Weight` is **kg**, `USER.Height` and `USER.Wingspan` are **cm**, all positive. They are current values, not a history. **Age is not stored** — it is derived from `DOB`.
- `GEAR.Cost` is the **catalog price in dollars**, ≥ 0 — not necessarily what a given user paid.
- Grades are shown **per style**: boulder uses `VScale`, sport and trad use `YDS` or `FrenchGrade`. A `GRADE` row carries a label only in the systems that apply to it, so the other columns are `NULL` — a V-scale row has `NULL` YDS. Never combine scales.
- Shared vocabularies: `TAG.TagName` is things like `crimp`, `sloper`, `overhang`; `GEAR.GearType` is things like `shoes`, `harness`, `chalk bag`.

### Business rules from our spec

The 24 rules from Milestone 1, numbered as they are there so our files and commits can cite them. Keep them true in the seed data, and enforce the ones assigned to `db/advanced/`.

**USER**
1. A User must have an `Email`; `Phone` is optional.
2. `Email` and `Username` are unique across all Users.
3. A User can have zero or many Sessions, Goals, and pieces of Gear.

**SESSION**
4. A Session belongs to exactly one User and takes place at exactly one Location.
5. `Feeling` must be an integer 1–5.
6. **A Session must contain at least one Attempt.** (Seed data: no childless sessions. The app saves a session together with its first attempt.)

**ATTEMPT**
7. An Attempt belongs to exactly one Session and is made on exactly one Problem.
8. **An Attempt's Problem must be at the same Location as its Session.** Keys cannot express this — it is the trigger (see Advanced features).
9. **`AttemptNumber` is unique per (Session, Problem) and increases sequentially from 1.** No gaps, no duplicates.
10. `Outcome` ∈ {`flash`, `send`, `fall`, `project`}.

**PROBLEM**
11. A Problem belongs to exactly one Location and has exactly one Grade.
12. `Style` ∈ {`boulder`, `sport`, `trad`}.
13. A Problem's grade is displayed per its Style: boulder → `VScale`, sport and trad → `YDS` or `FrenchGrade`.
14. `RemovedDate`, if set, cannot precede `SetDate`.
15. **A removed Problem keeps its historical Attempts but cannot be attempted in Sessions dated after removal.** (Seed data: if a problem has a `RemovedDate`, every session holding an attempt on it must be dated on or before that date.)

**TAG**
16. A Problem may have zero or more Tags; a Tag may apply to zero or more Problems.
17. A Problem cannot carry the same Tag twice, and `TagName` is unique.

**GEAR**
18. A User can own many Gear products and a Gear product can be owned by many Users — resolved by `USER_GEAR`.
19. Each `USER_GEAR` row is **one specific copy** owned by one User. A User can own several copies of the same product, each with its own `PurchaseDate` and `RetiredDate`.
20. `RetiredDate`, if set, cannot precede `PurchaseDate`.

**GOAL**
21. A Goal belongs to exactly one User and targets exactly one Grade.
22. `Status` ∈ {`active`, `achieved`, `abandoned`}.
23. **`AchievedDate` is non-null if and only if `Status` = `achieved`.** Both directions — an achieved goal must have a date, and an active or abandoned one must not.
24. `TargetDate` cannot precede `CreatedAt`.

Two more from the Milestone 1 assumptions that constrain seed data: `NULL` `RemovedDate` means the problem is still up (outdoor problems may have both dates empty), `NULL` `RetiredDate` means the gear is still in use, and a user may log **more than one session on the same date**.

### Advanced features

MySQL/MariaDB **does not support `ASSERTION`**, so advanced features must come from: **trigger**, **function**, **stored procedure**, **CHECK constraint**. We need **at least 2 different types across the team** — four triggers would not satisfy the requirement.

**Milestone 1 already committed us to a plan** (M1, "Enforcement"), so this is not an open question — it is trigger + CHECK, which already clears the two-types bar:

| Mechanism | What it enforces |
| --- | --- |
| Primary / foreign keys | Entity and referential integrity (rules 4, 7, 11, 16, 18, 21) |
| `CHECK` constraints | Value lists and ranges — `Feeling` 1–5, `Outcome`, `Style`, `Status` (rules 5, 10, 12, 22) and date order (rules 14, 20, 24) |
| `UNIQUE` constraints | `Username`, `Email`, `TagName`, and (`SessionID`, `ProblemID`, `AttemptNumber`) (rules 2, 9, 17) |
| **Trigger** | **Rule 8** — an Attempt's Problem must be at its Session's Location. Keys cannot express this. |

**What was actually built (Milestone 3, all pushed by Nov 9).** Two types are in use — triggers and CHECKs — so the two-types requirement is met.

| Owner | File | Type | What it enforces |
| --- | --- | --- | --- |
| Alex | `db/advanced/alex.sql` | 4 triggers | `USER.DOB` and `USER_GEAR.PurchaseDate` cannot be in the future (M2 validation; `CURDATE()` is not allowed inside a CHECK), on INSERT and on UPDATE |
| Chenyue | `db/advanced/chenyue.sql` | 3 triggers | On ATTEMPT insert: rule 8 (problem is at the session's location), rule 15 (not after the problem's `RemovedDate`), rule 9 (next sequential `AttemptNumber`). On update: only `Outcome` and `AttemptNotes` may change. On delete: rule 6, the last attempt of a session cannot be deleted |
| Kushaal | `db/advanced/kushaal.sql` | 3 triggers | Rule 13 for goals: a boulder goal targets a V-scale grade and a sport/trad goal a route grade, on insert and update; a GRADE row that is referenced cannot switch scale |
| Peijie | `db/advanced/peijie.sql` | 3 CHECKs | `LocationType` value list, `PROBLEM.Style` value list (rule 12), `RemovedDate >= SetDate` (rule 14) |

More CHECKs live in the schema files themselves (`Feeling`, `Status`, `AchievedDate` iff achieved, `TargetDate`, grade scale, positive body stats, `RetiredDate >= PurchaseDate`). `export.sh` dumps with `--routines --triggers --events`, so all of it lands in `COMMANDS.sql` automatically. For Milestone 4 every one of these has to be reachable from a screen in the app and written up in the report — see below.

## Host workflow

The host produces every deliverable from the production DB:

1. **Pull** — `git pull`, so production matches what is actually in the repo.
2. **Rebuild** — `./db/reset.sh`. Stop at the first error and tell the file's owner; the owner fixes it, not the host.
3. **Screenshots** → `docs/screenshots/`:
   - `DESC <table>;` and `SELECT COUNT(*) FROM <table>;` for **all 11 tables** (USER, LOCATION, GRADE, PROBLEM, TAG, PROBLEM_TAG, SESSION, ATTEMPT, GEAR, USER_GEAR, GOAL). Name them `desc_USER.png`, `count_USER.png`, …
   - The sample data in each table (at least 10 rows each).
   - Each advanced feature being tested — show it rejecting a bad row or returning the right value, not just that it exists.
4. **Export** — `./db/export.sh`, which writes:
   - `db/backups/climb_logger_YYYY-MM-DD_HHMM.sql` — timestamped `mysqldump` with `--routines --triggers --events`.
   - `db/backups/COMMANDS.sql` — that dump, a comment divider, then every file in `db/queries/` labelled with its source path. The dump does **not** contain our `SELECT`/`UPDATE`/`DELETE` queries, which is why they get appended.
   - Both are gitignored: they are generated artifacts, and `COMMANDS.sql` is submitted with the report rather than committed. Regenerate, don't hunt for an old copy.
5. **Submit** `COMMANDS.sql` with the report. Open it first and confirm every table and every query is in there.

**Alternative, no terminal:** export from phpMyAdmin instead — select `climb_logger` → *Export* tab → *Quick* → format **SQL** → *Go* — then paste the contents of each `db/queries/*.sql` onto the end of that file by hand to build `COMMANDS.sql`. Same result, more steps; `export.sh` just automates it.

**Demo:** to share the running app publicly during the demo, use the ngrok option from the XAMPP guide — with Apache running on port 80, `ngrok http 80` gives you a public URL that tunnels to your laptop. Start it right before the demo; the free URL changes every run.

## Milestone 3

**Deadline was Monday, November 9, 11:59pm.** Status as of Nov 24:

- [x] **All SQL written and pushed** — schema, seed, advanced and queries for all four areas, last commit `9a6fdae` on Nov 9.
- [x] **ERD** — `docs/erd.png`, added Nov 9.
- [ ] **Report deliverables** (hosting line, `DESC` + `COUNT(*)` screenshots for all 11 tables, sample rows, `COMMANDS.sql`, names and NetIDs) are not tracked in the repo. `docs/screenshots/` is still empty — whoever hosted, commit the screenshots there so they are not lost.

## Milestone 4 — final deliverable

**Deadline: Monday, November 30, 11:59pm. No late submissions.** Internal deadline is **Sunday Nov 29**; the official day is slack only. The handout is the Milestone 4 PDF — drop it in `docs/Milestone_4.pdf` next to M1 and M2.

**The report is [`docs/REPORT.md`](docs/REPORT.md)** — one document, one section per part of the handout (1 database design, 2a–2d database programming, 3 database-level security, 4 application-level security). All parts are written: the Markdown is the source, and [`docs/Climb-Logger-Final-Report.pdf`](docs/Climb-Logger-Final-Report.pdf) is the PDF built from it for submission. Edit the Markdown and rebuild the PDF; do not edit the PDF by hand. Part 5, the peer evaluation, is individual and not in the report.

### Decisions (confirm in the group chat on Tue Nov 24)

- **Stack: PHP 8 + PDO, served by XAMPP's Apache, plain HTML/CSS/JS.** Everyone already runs XAMPP, the course's hosting guide is written for Apache + ngrok, and PHP's `password_hash` and `$_SESSION` cover the security requirements with no new tooling. Details in [`app/README.md`](app/README.md).
- **Hosting: one teammate's laptop, via XAMPP + ngrok** — the setup in the course's *XAMPP Hosting Guide*. That laptop runs Apache (the app) and MySQL (the single shared database), and `ngrok http 80` gives everyone a public link to the same running app. Free, no new accounts beyond ngrok, and the M3 triggers already run on XAMPP's MariaDB. Free cloud MySQL was ruled out: Aiven's free MySQL plan closed to new services on Nov 6, and TiDB and free shared hosts do not support triggers.
- **Host: Kushaal** (decided in the group chat). Kushaal's laptop has to be on, charged and online for the integration test and the grading window. The host's jobs are listed under [Host for Milestone 4](#host-for-milestone-4).
- **Passwords: `USER` gets `PasswordHash VARCHAR(255) NOT NULL`.** The app cannot authenticate without it. Alex changes `docs/schema.md` first, then `db/schema/01_users_gear.sql`, then seeds every user with a bcrypt hash of the demo password `climb123`. Chenyue redoes `docs/erd.png` to match, because the report needs the *final* ERD and schema statements.

### What the grader checks, and who covers it

| Requirement (M4 spec) | How we meet it | Owner |
| --- | --- | --- |
| Retrieve, Add, Update, Delete through the app — never phpMyAdmin | Every area has a list page, an add form, an edit form and a delete action on its own tables | Everyone, own area |
| At least one of sort / search-filter / export / import | Locations list: search by name + filter by type. Session History: sort by date + **Download CSV** | Peijie, Chenyue |
| Multiple users at the same time, one shared DB | One database on the host's laptop, reached by everyone through the host's ngrok link; PHP sessions keep users apart; every query is scoped by the logged-in `UserID` | Host (DB + ngrok), Alex (sessions) |
| Returning users get their data back | Log in with username or email + password; sessions, gear and goals are keyed by `UserID` | Alex |
| Security at the database level | `db/security/grants.sql`: an app account with only `SELECT, INSERT, UPDATE, DELETE` on the 11 tables (no DDL, no GRANT), one account per developer, root never used by the app | Peijie |
| Security at the application level | `password_hash` / `password_verify`, `require_login()` on every page, redirect to login, users only see their own rows, prepared statements everywhere | Alex |
| All 11 tables used by the app | USER, GEAR, USER_GEAR (Alex) · GRADE, GOAL (Kushaal) · LOCATION, PROBLEM, TAG, PROBLEM_TAG (Peijie) · SESSION, ATTEMPT (Chenyue) | Everyone |
| Advanced SQL from M3 used by the app | Forms rely on the triggers and CHECKs in the table above and show the database's error message when a row is rejected | Everyone, own feature |
| Dynamic behaviour | Screens update from user input: filters, form validation messages, dashboard numbers from ATTEMPT rows | Everyone |

### Who does what

| Person | App screens (own folders under `app/`) | Infra and docs | Report sections |
| --- | --- | --- | --- |
| Alex | `accounts/` Log in, Sign up, Log out, Profile, Edit profile · `gear/` My Gear, Add gear, Retire gear | App skeleton (`config.php`, `includes/db.php`, `includes/auth.php`, `includes/layout.php`, tab bar, CSS) · `PasswordHash` column + seed hashes · run instructions in `app/README.md` · clean-clone deploy test | §2b where the app is hosted, §2c deploy instructions, §4 application-level security |
| Chenyue | `sessions/` Session History (sort + CSV export), New Session (saved with its first attempt in one transaction), Session Detail, Add Attempt, Delete Attempt | Update `docs/erd.png` for `PasswordHash` · run and write up the two-browser / two-laptop concurrency test | §1 ERD + schema statements |
| Peijie | `locations/` Locations list (search + type filter), Location Detail, Add Location · `problems/` Problem Detail, Add Problem, Edit Problem (tags) | `db/security/grants.sql`: the `climb_app` account the app logs in as, plus one account per developer | §2a where the DB is hosted, §3 database-level security |
| Kushaal | `home/` Home dashboard, Progress trends · `goals/` Goals list, Create goal, Update goal | Collect everyone's §2d paragraph and snippet · assemble the final report and submit it | §2d advanced SQL in the app (compiled), final document |

Everyone writes their own §2d paragraph: which of your screens hit your trigger or CHECK, what the user sees when it fires, and a snippet of the `catch (PDOException $e)` that shows the message.

Everyone submits the **peer evaluation** form individually by Nov 29 — the link is in the handout, it is not part of the report, and the form will not be reopened.

### Host for Milestone 4

**Who: Kushaal.** The host's jobs:

1. Keeps XAMPP (Apache + MySQL) working and the repo pulled: `git pull && ./db/reset.sh`, zero errors, after each round of pushes.
2. Links the app into Apache's `htdocs` (steps in [`app/README.md`](app/README.md#running-it)) and checks it loads at <http://localhost/climb/>.
3. Runs `php db/security/prepare_grants.php` to prepare Peijie's `grants.sql` template, then imports the generated, gitignored `db/security/grants.local.sql` on their MySQL (reuse the private file if it already exists; see [`db/security/README.md`](db/security/README.md)). Sets `APP_DB_USER` / `APP_DB_PASSWORD` in `.env` to the `climb_app` account, so the app never logs in as root (`DB_USER` stays root for `reset.sh`). Sets `APP_DEBUG=0` before sharing the link.
4. Installs ngrok, runs `ngrok http 80`, and posts the link in the chat for every shared test. The free link changes each time ngrok restarts, so it gets re-posted each time.
5. Has the laptop on, online and running all three (Apache, MySQL, ngrok) for the Nov 28 integration run and for anything the grader needs.

The report's hosting answers come from this: §2a "MariaDB, via XAMPP, on the host's laptop"; §2b "Apache via XAMPP on the same laptop, shared publicly with ngrok".

### What depends on what

Almost nothing. Every screen reads the other areas' tables from the **seed data**, not from another person's screens — Chenyue's New Session lists Peijie's seeded locations and problems, Kushaal's dashboard counts Chenyue's seeded attempts, and so on. So once the skeleton is in, each person builds their area alone, at their own pace, against their own local database.

The only real hand-offs:

| Blocked work | Waits on | When it unblocks |
| --- | --- | --- |
| Everyone's screens | Alex's app skeleton (login, `current_user_id()`, layout, a stub page in every folder) | **Tue Nov 24, tonight** |
| Chenyue's ERD and §1 schema statements | Alex's `PasswordHash` column | **Tue Nov 24, tonight** |
| Host applying the DB accounts | Peijie's `grants.sql` | Wed Nov 25 |
| Group integration + concurrency test | Everyone's screens pushed, host running ngrok | Sat Nov 28 |
| Final report | Everyone's sections | Sat Nov 28 |

Links between areas just use the agreed file names — for example Session Detail links to `../problems/detail.php?id=7` — and the skeleton's stub pages make those links work before the real page exists.

**Start now, no waiting:** reread your own `db/queries/<you>.sql` — every query your screens need is already in there, and turning each one into a PDO prepared statement is most of the work. Peijie can write `grants.sql` today. The host can install ngrok today. Anyone can draft their report section today.

### Checklist — each person on their own

Tick your own boxes (`- [ ]` → `- [x]`) in the same commit as the work, so this list is always the current status. "Screens done" means Retrieve, Add, Update and Delete for your tables all work through the app, each form shows the database's error message when one of our triggers or CHECKs refuses a row, and it is pushed.

**Group**

- [x] **Host chosen** and named in this README: Kushaal — **Tue Nov 24**
- [ ] **Integration call:** full walkthrough over the host's ngrok link + concurrency test with screenshots (see below) — **Sat Nov 28, afternoon**
- [ ] **Everyone has read the assembled report** — **Sun Nov 29**

**Alex**

- [x] `PasswordHash` column (`schema.md` → schema → seed) and AUTO_INCREMENT IDs on USER, GEAR, USER_GEAR — Tue Nov 24 (`655f54b`)
- [x] App skeleton: login, sign up, log out, layout + tab bar, a placeholder page in every folder, `app/README.md` run instructions — **Tue Nov 24, 11:59pm**, the only deadline others wait on (`655f54b`)
- [x] `accounts/profile_edit.php` — Edit profile (Update) — Wed Nov 25, 11:59pm
- [x] `gear/add.php` — Add gear (Add; shows the purchase-date trigger's message) — Wed Nov 25, 11:59pm
- [x] `gear/retire.php` + `gear/remove.php` — Retire gear (Update: set `RetiredDate`) and remove gear (Delete: a copy entered by mistake) — Wed Nov 25, 11:59pm
- [x] Report §2b, §2c, §4 + §2d paragraph and snippet, in [`docs/REPORT.md`](docs/REPORT.md) — Sat Nov 28, 12:00pm
- [ ] Fresh-clone deploy test, following `app/README.md` word for word — Sat Nov 28, 12:00pm

**Chenyue**

- [x] AUTO_INCREMENT on `SESSION.SessionID` and `ATTEMPT.AttemptID` in `db/schema/04_sessions_attempts.sql`, so the app can insert without picking IDs — Wed Nov 25, 11:59pm
- [x] `sessions/` screens done, including sort by date + **CSV export**, and New Session saved with its first attempt in one transaction — Wed Nov 25, 11:59pm
- [x] `docs/erd.png` redone with `PasswordHash` — Fri Nov 27, 11:59pm
- [x] Report §1 (ERD + schema statements) + §2d paragraph and snippet, in [`docs/REPORT.md`](docs/REPORT.md) — Sat Nov 28, 12:00pm
- [x] Concurrency test write-up, run locally (in §2c and §2d of the report) — Sat Nov 28; the run over the ngrok link is the group's Integration call box

**Peijie**

The screens and database grants passed local testing with the shared app skeleton. See the [module validation notes](app/locations/README.md#validation-completed-on-november-25-2026). The [report draft](db/security/REPORT.md) covers §2a, §3 and §2d; all three are now in the final report.

- [x] `db/security/grants.sql` pushed: `climb_app` (SELECT, INSERT, UPDATE, DELETE on the 11 tables only) + one account per developer — Wed Nov 25, 11:59pm
- [x] `locations/` + `problems/` screens done, including **search by name + filter by type** — Wed Nov 25, 11:59pm
- [x] Report §2a, §3 + §2d paragraph and snippet, in [`docs/REPORT.md`](docs/REPORT.md) — Sat Nov 28, 12:00pm

**Kushaal**

- [x] `home/` + `goals/` screens done — Wed Nov 25, 11:59pm (`1773e0b`, merged in PR #1)
- [x] Report template with the five section headings, ready for the others to drop into — Sat Nov 28, 12:00pm
- [x] §2d paragraph and snippet, plus everyone's §2d compiled — Sat Nov 28, 12:00pm
- [x] Report assembled from everyone's sections ([`docs/Climb-Logger-Final-Report.pdf`](docs/Climb-Logger-Final-Report.pdf))
- [ ] Report **submitted** — **Mon Nov 30, 11:59pm** (no late submissions)

**Host** (Kushaal)

- [x] ngrok installed; app reachable at the ngrok link from a teammate's laptop — Wed Nov 25, 11:59pm (<https://outpost-slicer-renounce.ngrok-free.dev/climb/>, checked Nov 30)
- [x] Pulled everyone's work, `./db/reset.sh` clean, `grants.sql` applied, `APP_DB_USER=climb_app`, `APP_DEBUG=0` — Fri Nov 27, 11:59pm

**Everyone, individually**

- [ ] Alex — peer evaluation submitted — **Mon Nov 30, 11:59pm** (the form closes for good)
- [ ] Chenyue — peer evaluation submitted — **Mon Nov 30, 11:59pm** (the form closes for good)
- [ ] Peijie — peer evaluation submitted — **Mon Nov 30, 11:59pm** (the form closes for good)
- [ ] Kushaal — peer evaluation submitted — **Mon Nov 30, 11:59pm** (the form closes for good)

Thanksgiving (Nov 26–27) has no deadlines except the ERD and the host's setup, both small. If your screens slip past Wednesday, use those two days and say so in the chat — but no new features after Wednesday.

### The two times we need each other

1. **Sat Nov 28, afternoon — one call, everyone.** Over the host's ngrok link: sign up → add gear → add location + problem → new session + attempt → goal → trends. Then the concurrency test: two browsers on one laptop and two different laptops at once, with screenshots for the report. Fix anything that breaks on the spot.
2. **Sun Nov 29 — everyone reads the assembled report** before Kushaal submits it.

Mon Nov 30 11:59pm is the official deadline and is slack only — no late submissions are accepted.
