# Climb Logger — Milestone 4 Final Report

| Name | NetID | Area |
| --- | --- | --- |
| Alex Yang | way9227 | USER, GEAR, USER_GEAR · accounts and gear screens · app framework |
| Chenyue Han | ch5085 | SESSION, ATTEMPT · session screens |
| Peijie Ma | pm3688 | LOCATION, PROBLEM, TAG, PROBLEM_TAG · location and problem screens · database accounts |
| Kushaal Latupalli | krl6958 | GRADE, GOAL · home, trends and goal screens · host |

Climb Logger is a mobile-first web app for tracking climbing sessions, attempts, goals and gear, built on the MariaDB database designed in Milestones 1–3. The code is in the team repository (<https://github.com/yangalex1081/climb-logger>): `db/` holds the SQL and `app/` holds the web app.

## 1 Database design

### 1a Final E-R diagram

![Climb Logger final E-R diagram](erd.png)

*Figure 1: final E-R diagram, 11 entities.* This is the Milestone 1 design with one Milestone 4 addition: `USER` gains **`PasswordHash`**, because the app now has to authenticate returning users (§4). Every table, attribute and relationship was checked against the database that `db/reset.sh` builds.

| Relationship | Cardinality | Meaning |
| --- | --- | --- |
| USER – SESSION | 1 : 0..N | A climber logs zero or many sessions; each session belongs to one climber |
| LOCATION – SESSION | 1 : 0..N | A location hosts zero or many sessions |
| SESSION – ATTEMPT | 1 : **1..N** | A session contains at least one attempt, never zero |
| PROBLEM – ATTEMPT | 1 : 0..N | A problem is attempted zero or many times |
| LOCATION – PROBLEM | 1 : 0..N | Each problem is set at one location |
| GRADE – PROBLEM | 1 : 0..N | Each problem has one grade |
| PROBLEM – TAG | M : N | Resolved by the associative entity PROBLEM_TAG |
| USER – GEAR | M : N | Resolved by USER_GEAR, which has its own key because a climber can own two copies of the same product, each with its own purchase and retired dates |
| USER – GOAL | 1 : 0..N | Each goal belongs to one climber |
| GRADE – GOAL | 1 : 0..N | Each goal targets one grade |

### 1b Final tables in schema statements

Underlining marks a primary key. The `@` prefix marks a foreign key.

<pre><code>USER(<u>UserID</u>, Username, FirstName, LastName, Phone, Email, PasswordHash, DOB, Weight, Height, Wingspan)
LOCATION(<u>LocationID</u>, Name, LocationType, Street, City, State, Country, Phone, Email)
GRADE(<u>GradeID</u>, VScale, YDS, FrenchGrade)
PROBLEM(<u>ProblemID</u>, @LocationID, @GradeID, Name, Style, Colour, SetDate, RemovedDate)
TAG(<u>TagID</u>, TagName)
PROBLEM_TAG(<u>@ProblemID</u>, <u>@TagID</u>)
SESSION(<u>SessionID</u>, @UserID, @LocationID, SessionDate, Feeling, SessionNotes)
ATTEMPT(<u>AttemptID</u>, @SessionID, @ProblemID, AttemptNumber, Outcome, AttemptNotes)
GEAR(<u>GearID</u>, GearType, Brand, Model, Cost)
USER_GEAR(<u>UserGearID</u>, @GearID, @UserID, PurchaseDate, RetiredDate)
GOAL(<u>GoalID</u>, @UserID, @GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt)</code></pre>

Two composite attributes from Milestone 1 are stored as separate columns because the app queries their parts separately: `USER.Name` as FirstName and LastName, and `LOCATION.Address` as Street, City, State and Country.

Changes since Milestone 3:

- `USER.PasswordHash` added.
- The surrogate keys of USER, GEAR, USER_GEAR, SESSION and ATTEMPT are now `AUTO_INCREMENT`, so the app never picks an ID itself. Working out `MAX(ID) + 1` in the app would give two climbers the same ID if they saved at the same moment. The seed data keeps its IDs; new rows continue after the highest one.

The full CREATE TABLE statements are in `db/schema/`.

## 2 Database programming

### 2a Where the database is hosted

The shared database runs on the XAMPP MariaDB installation on Kushaal Latupalli's Mac. Apache runs the PHP application on the same laptop. Users reach the application through the host's ngrok URL, which forwards HTTP to Apache, and the application reaches MariaDB through XAMPP's local Unix socket. MySQL itself is never exposed to the Internet. Every user's requests therefore read and write the same single database, while developers keep separate local copies only for development.

### 2b Where the app is hosted

Climb Logger is a mobile-first web app written in **PHP 8 with PDO**, with plain HTML, CSS and a few lines of JavaScript. There is no framework and nothing to install besides XAMPP.

Apache and PHP run on the same Mac as the shared MariaDB database (§2a). ngrok forwards requests for the `/climb/` app to Apache on loopback port 80. Anyone with the link, on a phone or laptop, uses the same running app and therefore the same database.

Public app URL: <https://outpost-slicer-renounce.ngrok-free.dev/climb/>

Deployment environment needed to run the project:

| Component | Version we used | Notes |
| --- | --- | --- |
| XAMPP | 8.4.28-0 | Bundles everything below; macOS or Windows |
| Apache | 2.4.71 | Serves `app/`; must allow `.htaccess` (`AllowOverride All`, XAMPP's default) |
| PHP | 8.4.28 | Needs the `pdo_mysql` extension, enabled in XAMPP by default |
| MariaDB | 10.11.19 | XAMPP's "MySQL"; enforces our CHECK constraints and triggers |
| Bash | macOS Terminal, or Git Bash on Windows | Runs `db/reset.sh`, which builds the database |
| ngrok | 3.39.13 | Only on the host, only to share the app publicly |

Each developer also runs the same stack locally against their own copy of the database while building. Those copies are for development only; the app that users and graders reach is the host's.

### 2c How to deploy and run the project

These steps start from a fresh copy of the repository and end with the app open in a browser. Paths are XAMPP's defaults.

**1. Install and start XAMPP.** Install XAMPP 8.0 or later from <https://www.apachefriends.org/>. Start **MySQL** and **Apache** from the XAMPP control panel (on macOS: XAMPP Manager, then *Manage Servers*).

**2. Give MySQL's root account a password.** XAMPP ships with a blank one. In phpMyAdmin (<http://localhost/phpmyadmin>) open *User accounts*, then `root`@`localhost`, then *Edit privileges*, then *Change password*.

**3. Get the code.** Use a GitHub account with access to the team repository.

```bash
git clone https://github.com/yangalex1081/climb-logger.git climb-logger
cd climb-logger
```

**4. Create the settings file.** It holds the database login and is never committed.

```bash
cp .env.example .env
```

Open `.env` and set `DB_PASSWORD` to the root password from step 2. Leave the other values as they are for a local run.

**5. Build the database.** From the repository root (on Windows, in Git Bash):

```bash
./db/reset.sh
```

This creates the `climb_logger` database and imports `db/schema/`, then `db/seed/`, then `db/advanced/` (our triggers and CHECK constraints). It drops any existing database with the name set in `.env`, so run it on a fresh or disposable copy, and confirm that it finishes with `SUCCESS`. It finds XAMPP's `mysql` client on its own; if it cannot, set `MYSQL_BIN` in `.env` to the folder that contains `mysql`.

**6. Put the app under Apache.** Link the `app/` folder into Apache's `htdocs` instead of copying it. Only `app/` is then served, while `.env` stays one level up, outside the web root, where the app reads it. Never copy the whole repository into `htdocs`, because that would publish `.env` and its password.

- macOS, from the repository root:
  ```bash
  ln -s "$(pwd)/app" /Applications/XAMPP/xamppfiles/htdocs/climb
  ```
- Windows, in Command Prompt as administrator:
  ```bat
  mklink /D C:\xampp\htdocs\climb "C:\path\to\climb-logger\app"
  ```

**macOS only.** XAMPP's Apache runs as the system user `daemon`, which macOS does not allow into your home folder, so the link from step 6 gives "Access forbidden". Let Apache run as your own user instead: open `/Applications/XAMPP/xamppfiles/etc/httpd.conf` with `sudo`, change the line `User daemon` to `User <your macOS username>`, and restart Apache:

```bash
sudo /Applications/XAMPP/xamppfiles/xampp restartapache
```

**7. Open the app.** Go to <http://localhost/climb/>. Log in with any seed account, for example username `yangalex`, password `climb123` (every seed user has that demo password), or create a new account with *Sign up*.

**8. Host only: use the limited database account and share the app.**

1. Create the restricted accounts from §3: run `php db/security/prepare_grants.php` (it writes `db/security/grants.local.sql` with random passwords, ignored by Git), then import that file as root with XAMPP's `mysql` client.
2. In `.env`, set `APP_DB_USER=climb_app` and `APP_DB_PASSWORD` to its password from that file, and set `APP_DEBUG=0` so visitors never see SQL errors. Keep `DB_USER=root`, because `db/reset.sh` needs it to rebuild the database.
3. Install ngrok from <https://ngrok.com> and connect it once with the auth token from its dashboard.
4. Save the traffic policy below as `ngrok-policy.json` in the repository root. It answers 404 for any request outside the app's `/climb/` paths. The `expressions` entry is one long line; keep it that way.

```json
{
  "on_http_request": [
    {
      "expressions": [
        "!req.url.path.matches('^/climb(/([A-Za-z0-9_][A-Za-z0-9_.-]*/)*([A-Za-z0-9_][A-Za-z0-9_.-]*)?)?$')"
      ],
      "actions": [
        { "type": "custom-response", "config": { "status_code": 404, "body": "Not found" } }
      ]
    }
  ]
}
```

5. From the repository root, start ngrok, then open the `https://` address it prints with `/climb/` added on the end:

   ```bash
   ngrok http http://127.0.0.1:80 --inspect=false --traffic-policy-file ./ngrok-policy.json
   ```

**Without Apache.** For a quick local check, PHP's built-in server also runs the app (`/Applications/XAMPP/xamppfiles/bin/php` on macOS, `C:\xampp\php\php.exe` on Windows):

```bash
php -S localhost:8000 -t app
```

Then open <http://localhost:8000/>. The shared deployment described above uses Apache.

**Troubleshooting.**

| What you see | Cause and fix |
| --- | --- |
| "Access forbidden" at `/climb/` (macOS) | Apache cannot read your home folder. Apply the macOS step under 6. |
| "Something went wrong", or `No such file or directory` with `APP_DEBUG=1` | MySQL is not running. Start it in XAMPP. |
| `Access denied for user` | The password in `.env` does not match MySQL's. |
| "This form expired" | The page sat open past the login session. Reload it and submit again. |
| An account you signed up with no longer logs in | `reset.sh` rebuilds the database from the seed data, so accounts created in the app are removed. Seed accounts always work. |

**Deployment verification.** Through the public ngrok link, every screen (Home, Progress Trends, Sessions, Session Detail, Locations, Problem Detail, Goals, Create Goal, Profile, My Gear and Add Gear) loaded with data and no errors. Requests for `/climb/.env` and the `includes/` folder were refused. The host configuration uses the limited `climb_app` account with debug mode disabled. The four of us also walked through the app together over the public link in our integration call.

**Several users at once, on the shared database.** On November 30 we repeated the concurrency test over the public ngrok link, against the host's database, from separate logins:

- Two climbers, `yangalex` and `beta_ben`, pressed Save on a new session at the same moment. Both saves succeeded and received different session IDs (34 and 33) from `AUTO_INCREMENT`. Each climber's Session History showed only their own new session, and opening the other climber's session returned HTTP 404.
- Eight logins as the same climber, like eight phones, then saved an attempt on the same session and problem at once. All eight saves succeeded, and Session Detail showed attempts #1 to #9 (#1 was the session's first attempt) with no duplicates or gaps, because Add Attempt locks the session row while it numbers the attempt (§2d).

Both test sessions were then deleted through the app. Chenyue had run the same checks earlier on a local server (PHP 8.3 with eight workers, MariaDB 10.11 and the limited app account): there, twelve simultaneous saves were numbered 1 to 13 with no duplicates or gaps.

### 2d Advanced SQL used by the app

Each of us wrote triggers and CHECK constraints for our own tables in Milestone 3 (`db/advanced/*.sql` and `db/schema/*.sql`). The app relies on them as the final guard: the pages are built so a normal climber does not break a rule, and when a write does break one, the database refuses it and the page shows why.

`db_error_message()` in `app/includes/helpers.php` is shared by all four of us. It returns a trigger's message unchanged (SQLSTATE 45000) and turns CHECK (4025), UNIQUE (1062) and foreign-key (1451, 1452) errors into plain sentences. Every page escapes the message before showing it.

#### Accounts and gear (Alex)

My pages rely on the four triggers in `db/advanced/alex.sql` and the CHECK, UNIQUE and foreign-key constraints on my tables (`db/schema/01_users_gear.sql`). Together they keep a climber's profile and gear history believable: nobody is born in the future, gear cannot be bought in the future or retired before it was bought, and two accounts cannot share a username or email.

| Advanced SQL | Rule it protects | App feature that uses it |
| --- | --- | --- |
| `trg_user_dob_ins` (BEFORE INSERT on USER) | Date of birth cannot be in the future | **Sign up** |
| `trg_user_gear_purchase_ins` (BEFORE INSERT on USER_GEAR) | Purchase date cannot be in the future | **Add gear** |
| `trg_user_dob_upd`, `trg_user_gear_purchase_upd` (BEFORE UPDATE) | The same two rules on updates | No screen edits these dates; the triggers guard any other write |
| `chk_user_gear_retireddate` (CHECK) | Rule 20: gear cannot be retired before it was bought | **Retire gear** |
| `chk_user_weight`, `chk_user_height`, `chk_user_wingspan`, `chk_gear_cost` (CHECK) | Body measurements and prices are positive | **Edit profile**, **Add gear** (the forms check first; the CHECKs are the backstop) |
| `uq_user_username`, `uq_user_email` (UNIQUE) | Rule 2: one account per username and per email | **Sign up**, **Edit profile** |
| `fk_user_gear_user ... ON DELETE CASCADE` | A gear copy always belongs to an existing climber | No screen deletes accounts; if one is deleted, its gear copies go with it |

**The database is the one that says no.** On Add gear, the purchase-date field deliberately has no upper limit in the browser. If a climber enters a date in the future, the insert reaches MariaDB, `trg_user_gear_purchase_ins` raises `SIGNAL SQLSTATE '45000'`, and the form shows the trigger's own message:

> USER_GEAR.PurchaseDate cannot be in the future

Sign up works the same way with `trg_user_dob_ins` and "USER.DOB cannot be in the future".

**Add gear is one transaction.** GEAR is a shared product catalog and USER_GEAR is one climber's copy, so adding gear may write two rows: the product, if it is new to the catalog, and the copy. Both happen inside one transaction. When the trigger refuses the copy, the rollback also removes the new product, so a refused form leaves nothing half-saved. We checked this: a future date left both tables with exactly the rows they had before.

```php
$pdo = db();
try {
    $pdo->beginTransaction();
    // find the product in GEAR, or INSERT it and use lastInsertId() ...
    $st = $pdo->prepare('INSERT INTO USER_GEAR (UserID, GearID, PurchaseDate, RetiredDate)
                         VALUES (?, ?, ?, NULL)');
    $st->execute([$userId, $gearId, $f['purchase_date']]);   // trigger fires here
    $pdo->commit();
    flash('success', 'Added ' . $f['brand'] . ' ' . $f['model'] . '.');
    redirect('gear/');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = db_error_message($e);   // SQLSTATE 45000: the trigger's own message
}
```

**Retire gear turns a CHECK failure into a sentence.** The date picker on Retire gear starts at the purchase date, but the database still enforces the rule for any request. When `chk_user_gear_retireddate` refuses the update, the page names the purchase date instead of showing the constraint:

```php
} catch (PDOException $e) {
    $error = strpos((string) ($e->errorInfo[2] ?? ''), 'chk_user_gear_retireddate') !== false
        ? 'The retired date cannot be before the purchase date (' . $gear['PurchaseDate'] . ').'
        : db_error_message($e);
}
```

**Two people taking the same username at once.** Sign up and Edit profile check first whether the username or email is taken. If two people submit the same one at the same moment, both checks can pass; the UNIQUE key then refuses the second insert with error 1062, and the page shows the same "already in use" message instead of failing.

Source files: `app/accounts/signup.php`, `app/accounts/profile_edit.php`, `app/gear/add.php`, `app/gear/retire.php`, `app/gear/remove.php`. The matching SQL is queries 1–17 in `db/queries/alex.sql`.

#### Sessions and attempts (Chenyue)

My pages rely on the three triggers in `db/advanced/chenyue.sql` and two CHECK constraints on my tables (`db/schema/04_sessions_attempts.sql`). They protect the rules that make a climbing log trustworthy: an attempt has to be on a problem that was really on the wall at that gym on that day, attempts on a problem are numbered 1, 2, 3 … with no gaps, and a session always has at least one attempt.

| Advanced SQL | Rule it protects | App feature that uses it |
| --- | --- | --- |
| `trg_attempt_bi_rules` (BEFORE INSERT on ATTEMPT) | Rule 8: the problem is at the session's location · Rule 9: AttemptNumber is the next number for that problem in that session · Rule 15: the problem was not taken down before the session date | **New Session** (its first attempt), **Add Attempt** |
| `trg_attempt_bu_rules` (BEFORE UPDATE on ATTEMPT) | Only Outcome and AttemptNotes may change, so an edit cannot break rules 8, 9 or 15 | **Edit Attempt** |
| `trg_attempt_bd_keep_last` (BEFORE DELETE on ATTEMPT) | Rule 9: only the latest attempt on a problem can be deleted · Rule 6: a session keeps at least one attempt | **Delete Attempt** on Session Detail |
| `chk_session_feeling` (CHECK) | Rule 5: Feeling is 1–5 | **New Session**, **Edit Session** |
| `chk_attempt_outcome` (CHECK) | Rule 10: Outcome is flash, send, fall or project | **Add Attempt**, **Edit Attempt** |
| `fk_attempt_session ... ON DELETE CASCADE` | Deleting a session deletes its attempts | **Delete Session**, the only way to remove a session's last attempt |

**The pages avoid the rules; the triggers enforce them.** Add Attempt lists only problems at the session's location that were still up on the session date, and fills in AttemptNumber itself. Session Detail shows a Delete button only on the latest try of each problem, and hides it when the session has a single attempt. The triggers still check every write, whatever sent it. A page left open in a second tab is a real example. If tab A deletes one of a session's two attempts, the stale tab B still offers to delete the other. When tab B tries, `trg_attempt_bd_keep_last` refuses and the page shows the trigger's own message:

> Rule 6: a session must keep at least one attempt; delete the session instead

Rule 9 works the same way. If tab A logs attempt 2 on a problem, tab B still shows Delete on attempt 1; the trigger refuses it with "Rule 9: only the latest attempt on a problem can be deleted (no gaps)". In both cases nothing changes and the climber stays on the session page. If tab B tries to delete an attempt that tab A already removed, the page says "That attempt was already deleted, maybe in another tab." instead of showing an error.

<p class="figures"><img src="screenshots/m4_sessions_rule6.png" alt="Rule 6 message on Session Detail"> <img src="screenshots/m4_sessions_rule9.png" alt="Rule 9 message on Session Detail"></p>

*Figure 2: a stale tab receives the rule 6 message (left) and the rule 9 message (right) on Session Detail.*

**New Session and its first attempt are one transaction.** Because of rule 6 a session is never saved on its own. New Session only checks the location, date and feeling and keeps them as a draft; Add Attempt then inserts the SESSION row and its first ATTEMPT row in one transaction. If a trigger refuses the attempt, the rollback removes the new session too, so the database never holds an empty session:

```php
$pdo = db();
try {
    $pdo->beginTransaction();
    if ($isDraft) {
        // New session: insert it first; its first attempt is number 1.
        $st = $pdo->prepare('INSERT INTO `SESSION` (UserID, LocationID, SessionDate, Feeling, SessionNotes)
                             VALUES (?, ?, ?, ?, ?)');
        $st->execute([$userId, $draft['LocationID'], $draft['SessionDate'], $draft['Feeling'], $draft['SessionNotes']]);
        $sessionId = (int) $pdo->lastInsertId();
        $nextNumber = 1;
    } else {
        // Existing session: lock its row so two saves on the same session take turns.
        $lock = $pdo->prepare('SELECT SessionID FROM `SESSION` WHERE SessionID = ? AND UserID = ? FOR UPDATE');
        $lock->execute([$sessionId, $userId]);
        // ... next AttemptNumber = MAX(AttemptNumber) + 1 for this session and problem
    }
    $st = $pdo->prepare('INSERT INTO ATTEMPT (SessionID, ProblemID, AttemptNumber, Outcome, AttemptNotes)
                         VALUES (?, ?, ?, ?, ?)');
    $st->execute([$sessionId, $problemId, $nextNumber, $values['outcome'], null_if_blank($values['notes'])]);   // trigger fires here
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    $dbError = db_error_message($e);   // e.g. "Rule 8: the problem is not at the session's location"
}
```

Each trigger raises `SIGNAL SQLSTATE '45000'` with a plain-English message, and the shared `db_error_message()` returns that message unchanged. For a CHECK failure it returns "That value is not allowed (chk_session_feeling)". The page escapes the text before showing it on the form, or as a flash message after a redirect. With `APP_DEBUG=0`, any other database error is shown only as "The database refused that change.", so SQL details and stack traces never reach the user.

**Two people logging at once.** Rule 9 numbers attempts per session and problem, so two saves at the same moment could both read the same `MAX(AttemptNumber)`. Add Attempt prevents this by locking the session row with `SELECT … FOR UPDATE` inside the transaction: the second save waits until the first commits, then numbers after it. We tested this with the limited `climb_app` account, first locally and then over the public link on the shared database (§2c, "Several users at once"): every simultaneous save succeeded and the attempts were numbered with no duplicates or gaps. Two climbers saving a new session at the same moment got different SessionIDs from `AUTO_INCREMENT`, and each saw only their own session; opening the other's returned "not found".

Source files: `app/sessions/attempt_add.php`, `attempt_delete.php`, `attempt_edit.php`, `edit.php`, `delete.php` and `_lib.php`. The matching SQL is Q2, Q5 and Q13–Q16 in `db/queries/chenyue.sql`.

#### Locations and problems (Peijie)

My pages use the three CHECK constraints in `db/advanced/peijie.sql`. The location form writes LocationType, the problem form writes Style, and the SetDate and RemovedDate inputs reach the date-order CHECK.

| Advanced SQL | Rule it protects | App feature that uses it |
| --- | --- | --- |
| `chk_location_type` (CHECK) | LocationType is gym or outdoor crag | **Add Location**, **Edit Location** |
| `chk_problem_style` (CHECK) | Style is boulder, sport or trad | **Add Problem**, **Edit Problem** |
| `chk_problem_dates` (CHECK) | A problem cannot be removed before it was set | **Add Problem**, **Edit Problem** |

A rejected write stays on the form and shows the database's error message. For example, submitting a removal date earlier than the set date produced the `chk_problem_dates` error and did not save the problem, and invalid location types and problem styles were rejected by `chk_location_type` and `chk_problem_style`.

**Saving a problem and its tags is one transaction.** If any tag link fails, the problem and all its new links are rolled back, so a form is never partly saved. The problem form uses this catch block:

```php
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $error = loc_database_error($e);
}
```

The helper uses the shared `db_error_message()`. It shows a readable explanation of a rejected write, including the CHECK constraint's name, and the page escapes it before display. With `APP_DEBUG=0` it never exposes SQL connection details or a stack trace:

```php
function loc_database_error(PDOException $error): string
{
    return db_error_message($error);
}
// In the form: loc_error($error) calls the shared, escaped form_error().
```

Source files: `app/locations/_form.php`, `app/problems/_form.php` and `app/locations/_common.php`. The search and filter queries and the CRUD examples are in `db/queries/peijie.sql`.

Validation on November 25, 2026 used PHP 8.2.12, MariaDB 10.4.32, all team schema, seed and advanced files, and the shared login, database, CSRF, error and layout helpers. All 54 integration checks passed with the limited app account. Thirteen additional browser views covered phone and desktop sizes, dark mode and the shared Problems navigation without horizontal overflow or JavaScript errors, and the real `db/reset.sh` completed successfully against the separate local database.

#### Grades and goals (Kushaal)

Home joins PROBLEM to GRADE to show the signed-in climber's best flashed or sent grade, and joins GOAL to GRADE to show active goal targets. Progress Trends uses the same GRADE table to chart sends over time on separate scales. The `chk_grade_scale` constraint keeps each GRADE row in one category: a boulder grade has a V-scale label, and a route grade has a YDS or French label, or both.

| Advanced SQL | Rule it protects | App feature that uses it |
| --- | --- | --- |
| `trg_goal_bi_grade_style` (BEFORE INSERT on GOAL) | A boulder goal targets a V-scale grade; a sport or trad goal targets a route grade | **Create Goal** |
| `trg_goal_bu_rules` (BEFORE UPDATE on GOAL) | The same rule when an edit changes the grade or style; CreatedAt never changes | **Update Goal** |
| `trg_grade_bu_keep_scale` (BEFORE UPDATE on GRADE) | A grade that goals or problems use cannot switch between boulder and route scales | Protects **Home**, **Progress Trends** and **Goals** |
| `chk_grade_scale` (CHECK) | Each grade is either a boulder grade or a route grade | **Home**, **Progress Trends** |
| `chk_goal_style`, `chk_goal_status` (CHECK) | Valid style and status values | **Create Goal**, **Update Goal** |
| `chk_goal_target_date` (CHECK) | The target date is on or after the creation date | **Create Goal**, **Update Goal** |
| `chk_goal_achieved_date` (CHECK) | An achieved goal has an achieved date; other statuses leave it empty | **Update Goal** |

Create Goal and Update Goal share one form, which filters the grade picker by climbing style. The triggers in `db/advanced/kushaal.sql` enforce the same rule when the app saves. If a submitted boulder goal uses a route grade, the trigger refuses the save with "GOAL grade must match the target style", and the form catches the error, keeps the entered values and shows the escaped message:

```php
// In app/goals/_form.php, after the INSERT or UPDATE inside the try block
} catch (PDOException $exception) {
    $error = db_error_message($exception);
}

// When rendering the form
form_error($error);
```

Source files: `app/home/index.php`, `app/home/trends.php` and `app/goals/`. The matching SQL is in `db/queries/kushaal.sql`.

## 3 Database security at the database level

### 3a Who the security is for

**The database-level security covers both developers and end users.**

- **End users** (climbers using the app) never get a database account. Every one of them reaches the database only through the app, which connects as one limited account, `climb_app`. All climbers are one category of user, so they share that account, and the app then limits each climber to their own rows (§4).
- **Developers** (the four of us) each have their own account, which can read every table but change only the tables that developer owns.

### 3b How access control is set up

The application connects as `climb_app`, not root. In `db/security/grants.sql`, this account receives SELECT, INSERT, UPDATE and DELETE on the eleven project tables. It does not receive CREATE, ALTER, DROP or GRANT OPTION, so even a bug in the app cannot change the schema or hand out privileges. An administrator account is used separately to build the schema, import seed data and apply the grants.

Each developer has a separate account: `climb_alex`, `climb_chenyue`, `climb_peijie` and `climb_kushaal`. Developers can read all project data but can insert, update and delete only their own tables. For example, Peijie's account can write LOCATION, PROBLEM, TAG and PROBLEM_TAG, but cannot update the USER table or alter the schema. All five accounts are restricted to `localhost`.

| Account | Who uses it | Read | Insert, update, delete | Schema changes |
| --- | --- | --- | --- | --- |
| `climb_app` | The web app, for every end user | All 11 tables | All 11 tables | None |
| `climb_alex` | Alex | All tables | USER, GEAR, USER_GEAR | None |
| `climb_chenyue` | Chenyue | All tables | SESSION, ATTEMPT | None |
| `climb_peijie` | Peijie | All tables | LOCATION, PROBLEM, TAG, PROBLEM_TAG | None |
| `climb_kushaal` | Kushaal | All tables | GRADE, GOAL | None |

The versioned grants file contains replacement tokens rather than real passwords. The host runs `php db/security/prepare_grants.php` to create a private `grants.local.sql` with five different random passwords, then imports that file as an administrator. Git ignores `*.local.sql`, and the helper never overwrites an existing password file. The app's password stays in the host's untracked `.env` as `APP_DB_PASSWORD`, with `APP_DB_USER=climb_app`; the separate `DB_USER` and `DB_PASSWORD` values are used only by the administrator's reset script.

These permissions were tested on a separate local MariaDB server. The application account could retrieve and change records, while CREATE TABLE and GRANT were rejected. A developer account could change its own location data but could not change USER or run ALTER TABLE. The prepared grants file could be imported twice without errors. The host's deployed app uses `climb_app`.

### 3c Privilege commands

These statements from `db/security/grants.sql` first reset the five accounts' privileges, then grant the intended ones.

```sql
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_app'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_alex'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_chenyue'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_peijie'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_kushaal'@'localhost';

-- End users, through the app
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.`USER` TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.LOCATION TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.GRADE TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.PROBLEM TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.TAG TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.PROBLEM_TAG TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.`SESSION` TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.ATTEMPT TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.GEAR TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.USER_GEAR TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.GOAL TO 'climb_app'@'localhost';

-- Developers: read everything, change only their own tables
GRANT SELECT ON climb_logger.* TO 'climb_alex'@'localhost', 'climb_chenyue'@'localhost',
                                  'climb_peijie'@'localhost', 'climb_kushaal'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.`USER` TO 'climb_alex'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.GEAR TO 'climb_alex'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.USER_GEAR TO 'climb_alex'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.`SESSION` TO 'climb_chenyue'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.ATTEMPT TO 'climb_chenyue'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.LOCATION TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.PROBLEM TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.TAG TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.PROBLEM_TAG TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.GRADE TO 'climb_kushaal'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.GOAL TO 'climb_kushaal'@'localhost';
```

## 4 Database security at the application level

The database's own accounts (§3) limit what the *app* can do. The app then decides what each *climber* can do. Every request goes through one shared file, `app/includes/bootstrap.php`, so the protections below apply to every page by default instead of being repeated page by page.

**1. Authentication: log in before using the app.** Every page except Log in and Sign up starts with `require_login()`. A visitor without a valid session is redirected to Log in and, after logging in, sent back to the page they asked for. The function returns the logged-in `UserID`, which the page then uses in every query.

```php
function require_login(): int
{
    $id = current_user_id();
    if ($id !== null && current_user() !== null) {
        return $id;
    }
    // ... not logged in (or the account no longer exists): go to Log in
    redirect('accounts/login.php' . ($next !== '' ? '?next=' . urlencode($next) : ''));
}
```

The page to return to (`next`) is checked against a pattern that only allows pages inside this app, so a crafted link cannot use our login page to forward climbers to another site. Logged-in climbers who open Log in or Sign up are sent to Home instead.

**2. Password hashing.** Passwords are never stored. Sign up saves a bcrypt hash from PHP's `password_hash()` in `USER.PasswordHash`, and Log in checks the typed password with `password_verify()`. The plain password never reaches the database or a log. Log in gives the same message whether the username or the password was wrong, so it cannot be used to discover which accounts exist; Sign up likewise says only "That username or email is already in use."

```php
// Sign up
$st->execute([$username, $firstName, $lastName, $email,
              password_hash($password, PASSWORD_DEFAULT), $dob, $phone]);

// Log in
$st = db()->prepare('SELECT UserID, PasswordHash FROM `USER` WHERE Username = ? OR Email = ? LIMIT 1');
$st->execute([$login, $login]);
$user = $st->fetch();
if ($user && password_verify($password, $user['PasswordHash'])) {
    log_in((int) $user['UserID']);
    redirect($next ?? 'home/');
}
$error = 'That username/email and password do not match.';
```

**3. Sessions.** After a successful login the session ID is replaced (`session_regenerate_id`), so an ID planted before login is useless. The session cookie is `HttpOnly` (page scripts cannot read it), `SameSite=Lax` (other sites cannot send it with their forms) and `Secure` whenever the app is reached over HTTPS, which is always the case through ngrok. Log out is a POST form, so a link on another site cannot log a climber out.

```php
session_set_cookie_params([
    'path' => BASE_URL === '' ? '/' : BASE_URL . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $https,     // true behind ngrok's https
]);
```

**4. Each climber sees and changes only their own data.** The `UserID` in every query comes from the server-side session, never from the browser. An ID in the address bar, such as `gear/retire.php?id=21`, is always matched together with the logged-in climber, so changing the number to someone else's item finds nothing and the page answers "not found". Updates and deletes carry the same condition, so they cannot touch another climber's row even if the request is forged.

```php
// gear/retire.php: open one piece of gear
$st = db()->prepare('SELECT ... FROM USER_GEAR AS ug JOIN GEAR AS g ON g.GearID = ug.GearID
                     WHERE ug.UserGearID = ? AND ug.UserID = ?');
$st->execute([$id, $userId]);      // $userId from require_login()

// gear/remove.php: delete it
$st = db()->prepare('DELETE FROM USER_GEAR WHERE UserGearID = ? AND UserID = ?');
$st->execute([(int) post('id'), $userId]);
```

The sessions, goals and profile pages follow the same rule, which is also what keeps simultaneous users from interfering with each other.

**5. SQL injection.** All SQL uses PDO prepared statements with `?` placeholders, and emulated prepares are switched off, so MariaDB receives the values separately from the SQL text. No query is ever built by pasting user input into a string.

```php
$pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,   // real server-side prepared statements
]);
```

**6. Cross-site scripting.** Everything printed from the database or from a form goes through `e()`, a wrapper around `htmlspecialchars`. A climber who types `<script>` into their session notes sees that text displayed, not run.

**7. Forged form submissions (CSRF).** Every form carries a random per-session token, and every page that saves data checks it before doing anything else. A form submitted from another site has no valid token and is rejected with HTTP 400.

```php
function csrf_check(): void
{
    $sent = (string) ($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('This form expired. Go back, reload the page and try again.');
    }
}
```

**8. Input validation and error messages.** Each form checks required fields, lengths, dates and numbers before writing, and the database's triggers and CHECK constraints check again (§2d). Database refusals are turned into plain sentences by `db_error_message()`. With `APP_DEBUG=0` on the host, any unexpected error shows only "Something went wrong" or "The database refused that change." The details go to Apache's error log, so visitors never see SQL, table names or stack traces.

**9. Secrets and files stay private.** The database password exists only in `.env` at the repository root. Apache serves only the `app/` folder, so `.env` is outside the web root, and `.env` is excluded from Git. `app/.htaccess` turns off folder listings, refuses any dotfile, and answers 404 for `includes/`, the folder of code that pages load. On the host the app connects as the limited `climb_app` account from §3, never as root.

**How we tested it.** Against the real database: a logged-out visitor is redirected from every page; a wrong password is refused with the generic message; a form posted without its token gets HTTP 400; opening, retiring or removing another climber's gear by changing the ID returns "not found" and changes nothing; the cookie carries `HttpOnly` and `SameSite=Lax`; and after Log out every page is locked again.
