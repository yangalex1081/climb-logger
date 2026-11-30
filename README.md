# Climb Logger

Climb Logger is a climbing progress tracker, built for our database course. It is a MariaDB database (XAMPP's "MySQL") plus a **mobile-first PHP web app**. Climbers have their phone with them at the wall, and a browser app needs no app-store install while still working on a laptop for reviewing past sessions.

The app records who is climbing, where they climb, what they climb and how each attempt went, so a climber can see their progress over time. A climber logs a **session** at a **location** on a given date. Inside that session they log **attempts** on specific **problems**, each with an attempt number and an outcome (flash, send, fall or project). Problems carry a **grade** (V-scale, YDS or French), a style, a colour and descriptive **tags**. Climbers also track the **gear** they own and the **goals** they are working toward, for example "send a V6 boulder by March".

- **Final report:** [`docs/Climb-Logger-Final-Report.pdf`](docs/Climb-Logger-Final-Report.pdf). The Markdown source is [`docs/REPORT.md`](docs/REPORT.md).
- **Live app:** <https://outpost-slicer-renounce.ngrok-free.dev/climb/>, served from the host's laptop through ngrok while it is running.
- **Demo login:** any seed user, for example `yangalex`, with the password `climb123`. You can also create an account with *Sign up*.

## Team

| Name | NetID | Tables | Screens |
| --- | --- | --- | --- |
| Alex Yang | way9227 | USER, GEAR, USER_GEAR | Log in, Sign up, Profile, Edit profile, My Gear, Add, Retire and Remove gear · app framework |
| Chenyue Han | ch5085 | SESSION, ATTEMPT | Session History (sort, CSV export), New Session, Session Detail, Add, Edit and Delete Attempt, Edit and Delete Session |
| Peijie Ma | pm3688 | LOCATION, PROBLEM, TAG, PROBLEM_TAG | Locations (search, type filter), Location Detail, Add, Edit and Delete Location, Problem Detail, Add, Edit and Delete Problem, Tags · database accounts |
| Kushaal Latupalli | krl6958 | GRADE, GOAL | Home dashboard, Progress Trends, Goals, Create, Update and Delete Goal · host |

Each person's screens read and write the tables they own.

## How the app meets the Milestone 4 requirements

| Requirement | How Climb Logger meets it |
| --- | --- |
| Retrieve, add, update and delete through the app | Every area has list and detail pages, an add form, an edit form and a delete action on its own tables. |
| Sort, search, filter or export | Session History sorts by date and downloads a **CSV export**. Locations are searchable by name and filterable by type. Goals filter by status and sort by date. |
| Dynamic behaviour | Pages update from user input: filters and sorting, the grade picker that follows the chosen style, form validation messages, and dashboard and trend numbers computed from the climber's attempts. |
| Several users at once, on one shared database | One MariaDB database on the host's laptop, which everyone reaches through the same ngrok link. PHP sessions keep users apart, every query is scoped to the logged-in `UserID`, and multi-row saves run in transactions. |
| Returning users | Log in with a username or email and a password. Sessions, attempts, gear and goals are all keyed by `UserID`. |
| Security at the database level | [`db/security/grants.sql`](db/security/grants.sql) creates a `climb_app` account limited to SELECT, INSERT, UPDATE and DELETE on the 11 tables, which is the only account the app uses, plus one limited account per developer. See report §3. |
| Security at the application level | Bcrypt password hashing, `require_login()` on every page, per-user row scoping, prepared statements, output escaping, CSRF tokens and hardened session cookies. See report §4. |
| All 11 tables used by the app | USER, GEAR, USER_GEAR · GRADE, GOAL · LOCATION, PROBLEM, TAG, PROBLEM_TAG · SESSION, ATTEMPT |
| Milestone 3 advanced SQL used by the app | Forms rely on the triggers and CHECK constraints listed under [Advanced SQL](#advanced-sql), and show the database's own message when one refuses a row. See report §2d. |

## Running it

The full deployment steps are in report §2c, and the app's own notes are in [`app/README.md`](app/README.md). In short:

1. Install XAMPP and start **MySQL** and **Apache**. Give MySQL's `root` account a password.
2. In the repository root, run `cp .env.example .env` and set `DB_PASSWORD` to that password. `.env` is gitignored and never committed.
3. Build the database with `./db/reset.sh` (on Windows, from Git Bash). It drops and recreates `climb_logger`, then imports the schema, the seed data and the advanced SQL, and must finish with `SUCCESS`. It finds XAMPP's `mysql` client on its own; if it cannot, set `MYSQL_BIN` in `.env`.
4. Link `app/` into Apache's `htdocs` as `climb`, so that only `app/` is served and `.env` stays outside the web root. On macOS: `ln -s "$(pwd)/app" /Applications/XAMPP/xamppfiles/htdocs/climb`.
5. Open <http://localhost/climb/> and log in as `yangalex` / `climb123`.

Without Apache, run `php -S localhost:8000 -t app` from the repository root and open <http://localhost:8000/>.

## Repository layout

```
climb-logger/
  README.md
  .env.example              <- copy to .env and fill in; .env is never committed
  app/                      <- the web app: PHP 8 + PDO on XAMPP's Apache
    README.md               <- stack, folder ownership, how to run and share it
    index.php, config.php, .htaccess
    includes/               <- bootstrap, database connection, login, helpers, page layout
    assets/                 <- shared CSS and JavaScript
    accounts/  gear/        <- Alex
    sessions/               <- Chenyue
    locations/  problems/   <- Peijie
    home/  goals/           <- Kushaal
  db/
    schema/                 <- CREATE TABLE statements, run in order 01 -> 04
      01_users_gear.sql          USER, GEAR, USER_GEAR                 (Alex)
      02_grades_goals.sql        GRADE, GOAL                           (Kushaal)
      03_locations_problems.sql  LOCATION, PROBLEM, TAG, PROBLEM_TAG   (Peijie)
      04_sessions_attempts.sql   SESSION, ATTEMPT                      (Chenyue)
    seed/                   <- sample rows, same four files and owners
    advanced/               <- triggers and CHECK constraints, one file per person
    queries/                <- the SQL behind each screen, one file per person
    security/               <- grants.sql template, prepare_grants.php and setup notes
    reset.sh                <- rebuild the database from this repository
    export.sh               <- write a full dump plus every query to db/backups/
    backups/                <- generated dumps (gitignored)
  docs/
    Climb-Logger-Final-Report.pdf, REPORT.md   <- the Milestone 4 report
    Milestone_1.pdf, Milestone_2.pdf           <- earlier milestone reports
    schema.md               <- final relational schema and relationship list
    erd.png, erd.svg        <- final E-R diagram (built by erd_build.py)
    ui.md                   <- Milestone 2 UI design: screens, navigation, validation rules
    screenshots/            <- screenshots used in the report
```

All SQL in the repository was written by us. `./db/reset.sh` imports `db/schema/` (01 to 04), then `db/seed/`, then `db/advanced/`, so foreign-key parents always exist before their children. The advanced SQL runs last, on a fully populated database. `db/queries/` is not imported; those files hold the queries each screen runs, with comments.

## Database

The final schema and relationships are in [`docs/schema.md`](docs/schema.md) and report §1. All tables use InnoDB (for real foreign keys) and `utf8mb4`.

### Domains and units

| Column | Allowed values |
| --- | --- |
| `LOCATION.LocationType` | `gym`, `outdoor crag` |
| `PROBLEM.Style`, `GOAL.TargetStyle` | `boulder`, `sport`, `trad` |
| `ATTEMPT.Outcome` | `flash`, `send`, `fall`, `project` |
| `GOAL.Status` | `active`, `achieved`, `abandoned` |
| `SESSION.Feeling` | integer 1–5 (1 worst, 5 best) |

- `USER.Weight` is in kg; `USER.Height` and `USER.Wingspan` are in cm. All are positive. Age is not stored; it is derived from `DOB`. Passwords are stored only as a bcrypt hash in `USER.PasswordHash`.
- `GEAR.Cost` is the catalog price in dollars, not necessarily what a climber paid. GEAR is a shared product catalog; each USER_GEAR row is one copy a climber owns.
- Grades are shown per style: boulder problems use `VScale`, and sport and trad use `YDS` or `FrenchGrade`. A GRADE row carries labels only for the scales that apply to it.
- Dates are `YYYY-MM-DD`. "Has not happened yet" is `NULL`: a problem still on the wall has no `RemovedDate`, gear still in use has no `RetiredDate`, and an unachieved goal has no `AchievedDate`.

### Business rules

These are the 24 rules from Milestone 1, numbered as they are there. The report and the app's error messages cite them by number.

**USER**

1. A User must have an `Email`; `Phone` is optional.
2. `Email` and `Username` are unique across all Users.
3. A User can have zero or many Sessions, Goals and pieces of Gear.

**SESSION**

4. A Session belongs to exactly one User and takes place at exactly one Location.
5. `Feeling` must be an integer 1–5.
6. A Session must contain at least one Attempt. The app saves a new session together with its first attempt, in one transaction.

**ATTEMPT**

7. An Attempt belongs to exactly one Session and is made on exactly one Problem.
8. An Attempt's Problem must be at the same Location as its Session.
9. `AttemptNumber` is unique per (Session, Problem) and increases sequentially from 1, with no gaps and no duplicates.
10. `Outcome` is one of `flash`, `send`, `fall`, `project`.

**PROBLEM**

11. A Problem belongs to exactly one Location and has exactly one Grade.
12. `Style` is one of `boulder`, `sport`, `trad`.
13. A Problem's grade is shown per its Style: boulder uses `VScale`, and sport and trad use `YDS` or `FrenchGrade`.
14. `RemovedDate`, if set, cannot precede `SetDate`.
15. A removed Problem keeps its past Attempts but cannot be attempted in Sessions dated after its removal.

**TAG**

16. A Problem may have zero or more Tags, and a Tag may apply to zero or more Problems.
17. A Problem cannot carry the same Tag twice, and `TagName` is unique.

**GEAR**

18. A User can own many Gear products, and a product can be owned by many Users; USER_GEAR resolves this.
19. Each USER_GEAR row is one specific copy owned by one User. A User can own several copies of the same product, each with its own `PurchaseDate` and `RetiredDate`.
20. `RetiredDate`, if set, cannot precede `PurchaseDate`.

**GOAL**

21. A Goal belongs to exactly one User and targets exactly one Grade.
22. `Status` is one of `active`, `achieved`, `abandoned`.
23. `AchievedDate` is set if and only if `Status` is `achieved`.
24. `TargetDate` cannot precede `CreatedAt`.

### Advanced SQL

MariaDB has no `ASSERTION`, so the rules that keys cannot express are enforced with **triggers** and **CHECK constraints**: two different kinds of advanced SQL.

| Owner | File | Type | What it enforces |
| --- | --- | --- | --- |
| Alex | `db/advanced/alex.sql` | 4 triggers | `USER.DOB` and `USER_GEAR.PurchaseDate` cannot be in the future, on insert and on update (a CHECK cannot use `CURDATE()`) |
| Chenyue | `db/advanced/chenyue.sql` | 3 triggers | On ATTEMPT insert: rules 8, 9 and 15. On update: only `Outcome` and `AttemptNotes` may change. On delete: only the latest attempt on a problem can be deleted (rule 9), and a session keeps at least one attempt (rule 6) |
| Kushaal | `db/advanced/kushaal.sql` | 3 triggers | Rule 13 for goals: a boulder goal targets a V-scale grade and a sport or trad goal a route grade, on insert and update; `CreatedAt` cannot change; a grade in use cannot switch scale |
| Peijie | `db/advanced/peijie.sql` | 3 CHECKs | `LocationType` values, `PROBLEM.Style` values (rule 12), `RemovedDate >= SetDate` (rule 14) |

More CHECK, UNIQUE and foreign-key constraints are in the schema files themselves: `Feeling` 1–5, `Outcome` and `Status` values, rule 23, `TargetDate` (rule 24), one scale per grade, positive body measurements and prices, `RetiredDate >= PurchaseDate` (rule 20), and unique usernames, emails and tag names. Report §2d explains which screen reaches each one and what the climber sees when it refuses a row.
