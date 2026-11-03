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
    backups/            <- generated dumps and COMMANDS.sql (gitignored)
    reset.sh            <- rebuild your local DB from this repo
    export.sh           <- host only: produce the report deliverables
  app/
    README.md           <- web app, Milestone 4, stack TBD
  docs/
    schema.md           <- final relational schema + ERD placeholder
    screenshots/        <- DESC and SELECT COUNT(*) screenshots for the report
```

Every `.sql` file currently holds only a comment header (purpose, owner, tables, what it depends on, and the fresh-import reminder). **All SQL is written by us** — nothing in this repo is generated.

## Environments

There are two kinds of database, and the difference matters:

**Local (everyone).** Each of the four of us runs XAMPP on our own laptop and builds an identical `climb_logger` database straight from this repo with `./db/reset.sh`. Your local DB is **disposable** — it is safe to break, and you can rebuild it from scratch in seconds, as often as you like. Day-to-day work — writing your schema file, testing your queries, developing the app — happens here. If you wreck it, run `reset.sh` and move on.

**Production (host only).** One teammate is the **host**. They run the "production" database on their laptop: the one we take report screenshots from, the one `COMMANDS.sql` is exported from, and the one the demo runs against. It is built the same way, from this repo, so there is nothing special in it — "production" just means *the copy we point at for deliverables*.

Production lives on the host's laptop, so **nobody else connects to it directly** — there is no shared server, and we are not opening MySQL to the network. Everyone else works against their own local DB and shares work by pushing `.sql` files. The only path from your machine into production is: commit → push → host pulls → host runs `reset.sh`.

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

Still unclaimed, if someone wants a third type (a procedure or function would add variety): rule 6 (a Session must keep ≥1 Attempt), rule 9's sequential-from-1 numbering, rule 15 (no attempt in a session dated after the problem's `RemovedDate`), and rule 23's if-and-only-if between `Status` and `AchievedDate` — which can also be written as a single `CHECK`.

Say in the group chat which one you are taking, and note it in your `db/advanced/<name>.sql` header. `export.sh` dumps with `--routines --triggers --events`, so whatever you create lands in `COMMANDS.sql` automatically.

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

**Deadline: Monday, November 9, 11:59pm.**

- [ ] **Hosting line** — where the database is hosted: MySQL (MariaDB) hosted locally via XAMPP, managed through phpMyAdmin, on the host's laptop.
- [ ] **`DESC` + `SELECT COUNT(*)` screenshots for every table** — all 11.
- [ ] **Sample data for every table** — the rows themselves, ≥10 per table.
- [ ] **All SQL commands** — `db/backups/COMMANDS.sql` from `./db/export.sh`.
- [ ] **Names and NetIDs** — Alex Yang (way9227), Chenyue Han (ch5085), Peijie Ma (pm3688), Kushaal Latupalli (krl6958).

Internal target: everything pushed and integration-tested by **Sunday Nov 8**, so there is a day of slack before the deadline.
