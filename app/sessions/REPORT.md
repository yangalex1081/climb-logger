# Chenyue Han Milestone 4 report draft

Sections for Kushaal to drop into the final report: §1 (database design) and my §2d paragraph and snippet. At the end are notes from my local concurrency test, for whoever writes up the shared-host test.

## Section 1 Database design

### 1a Final E-R diagram

![Climb Logger final E-R diagram](../../docs/erd.png)

*Figure: final E-R diagram, 11 entities.* The design is the Milestone 1 diagram with one Milestone 4 change: `USER` gains **`PasswordHash`**, because the app now has to authenticate returning users. It stores a bcrypt hash from PHP's `password_hash()`, never the password itself. Every table, attribute and relationship was checked against the database built by `db/reset.sh`.

Relationships and cardinalities:

| Relationship | Cardinality | Meaning |
| --- | --- | --- |
| USER – SESSION | 1 : 0..N | A climber logs zero or many sessions; each session belongs to one climber |
| LOCATION – SESSION | 1 : 0..N | A location hosts zero or many sessions |
| SESSION – ATTEMPT | 1 : **1..N** | A session contains at least one attempt (never zero) |
| PROBLEM – ATTEMPT | 1 : 0..N | A problem is attempted zero or many times |
| LOCATION – PROBLEM | 1 : 0..N | Each problem is set at one location |
| GRADE – PROBLEM | 1 : 0..N | Each problem has one grade |
| PROBLEM – TAG | M : N | Resolved by the associative entity PROBLEM_TAG |
| USER – GEAR | M : N | Resolved by USER_GEAR, which has its own key because a climber can own two copies of the same product, each with its own PurchaseDate and RetiredDate |
| USER – GOAL | 1 : 0..N | Each goal belongs to one climber |
| GRADE – GOAL | 1 : 0..N | Each goal targets one grade |

### 1b Final tables in schema statements

The primary key is the first attribute of each table; `@` marks a foreign key.

```
USER(UserID, Username, FirstName, LastName, Phone, Email, PasswordHash, DOB, Weight, Height, Wingspan)
LOCATION(LocationID, Name, LocationType, Street, City, State, Country, Phone, Email)
GRADE(GradeID, VScale, YDS, FrenchGrade)
PROBLEM(ProblemID, @LocationID, @GradeID, Name, Style, Colour, SetDate, RemovedDate)
TAG(TagID, TagName)
PROBLEM_TAG(@ProblemID, @TagID)                  -- composite primary key
SESSION(SessionID, @UserID, @LocationID, SessionDate, Feeling, SessionNotes)
ATTEMPT(AttemptID, @SessionID, @ProblemID, AttemptNumber, Outcome, AttemptNotes)
GEAR(GearID, GearType, Brand, Model, Cost)
USER_GEAR(UserGearID, @GearID, @UserID, PurchaseDate, RetiredDate)
GOAL(GoalID, @UserID, @GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt)
```

Primary keys in the final report should be underlined (UserID, LocationID, GradeID, ProblemID, TagID, ProblemID + TagID, SessionID, AttemptID, GearID, UserGearID, GoalID).

Two composite attributes from Milestone 1 are stored as separate columns because the app queries their parts separately: `USER.Name` as FirstName and LastName, and `LOCATION.Address` as Street, City, State and Country.

Changes since Milestone 3:

- `USER.PasswordHash` added (Alex, Nov 24).
- Surrogate keys on USER, GEAR, USER_GEAR, SESSION and ATTEMPT are now `AUTO_INCREMENT`, so the app never picks an ID itself. Working out `MAX(ID) + 1` in the app would give two climbers the same ID if they saved at the same moment. The seed data keeps its IDs; new rows continue after the highest one.

The full CREATE TABLE statements are in `db/schema/` and in `COMMANDS.sql`.

## Section 2d Advanced SQL used by the sessions pages

My pages (`app/sessions/`) rely on the three triggers in `db/advanced/chenyue.sql` and two CHECK constraints on my tables. They protect the rules that make a climbing log trustworthy: an attempt has to be on a problem that was really on the wall at that gym on that day, attempts on a problem are numbered 1, 2, 3 … with no gaps, and a session always has at least one attempt.

| Advanced SQL | Rules | App feature that uses it |
| --- | --- | --- |
| `trg_attempt_bi_rules` (BEFORE INSERT on ATTEMPT) | 8: the problem is at the session's location · 9: AttemptNumber is the next number for that problem in that session · 15: the problem was not taken down before the session date | **New Session** (the first attempt) and **Add Attempt** |
| `trg_attempt_bu_rules` (BEFORE UPDATE on ATTEMPT) | Only Outcome and AttemptNotes may change, so an edit cannot break rules 8, 9 or 15 | **Edit Attempt** |
| `trg_attempt_bd_keep_last` (BEFORE DELETE on ATTEMPT) | 9: only the latest attempt on a problem can be deleted · 6: a session keeps at least one attempt | **Delete Attempt** on Session Detail |
| `chk_session_feeling` (CHECK) | 5: Feeling is 1–5 | **New Session**, **Edit Session** |
| `chk_attempt_outcome` (CHECK) | 10: Outcome is flash, send, fall or project | **Add Attempt**, **Edit Attempt** |

**How the app and the database share the work.** The pages are built so that a normal climber never breaks a rule. Add Attempt lists only problems at the session's location that were still up on the session date, and the app fills in AttemptNumber itself. Session Detail shows a Delete button only on the latest try of each problem, and hides it when the session has a single attempt. The database is still the final guard: the triggers check the same rules on every write, whatever sent it. A page left open in a second tab is a real example. If tab A deletes one of a session's two attempts, the stale tab B still offers to delete the other. When tab B tries, `trg_attempt_bd_keep_last` refuses, and the page shows the trigger's own message:

> Rule 6: a session must keep at least one attempt; delete the session instead

The same happens with rule 9. If tab A logs attempt 2 on a problem, tab B still shows Delete on attempt 1. The trigger refuses that delete with "Rule 9: only the latest attempt on a problem can be deleted (no gaps)". In both cases nothing is changed and the climber stays on the session page.

![Rule 9 message shown on Session Detail](../../docs/screenshots/m4_sessions_rule9.png)

**New Session and its first attempt are one transaction.** Rule 6 means a session cannot be saved on its own. New Session only checks the location, date and feeling and keeps them as a draft. Add Attempt then inserts the SESSION row and its first ATTEMPT row inside one transaction. If the trigger refuses the attempt, the session insert is rolled back too, so the database never holds an empty session:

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
    $st->execute([$sessionId, $problemId, $nextNumber, $values['outcome'], null_if_blank($values['notes'])]);
    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    $dbError = db_error_message($e); // e.g. "Rule 8: the problem is not at the session's location"
}
```

Each trigger raises `SIGNAL SQLSTATE '45000'` with a plain-English message, and Alex's shared `db_error_message()` returns that message unchanged for SQLSTATE 45000. For a CHECK failure it returns "That value is not allowed (chk_session_feeling)". The page escapes the text before showing it on the form, or as a flash message after a redirect. With `APP_DEBUG=0`, any other database error is shown only as "The database refused that change.", so SQL details and stack traces never reach the user.

Source files: `app/sessions/attempt_add.php`, `attempt_delete.php`, `attempt_edit.php`, `edit.php` and `_lib.php`. The CRUD examples, including the transaction and the `FOR UPDATE` lock, are Q2, Q5 and Q13–Q16 in `db/queries/chenyue.sql`.

## Notes for the concurrency write-up (host)

I could not run the shared-host test because I am travelling without my laptop on Nov 28. Before leaving I ran the same checks locally, with the limited `climb_app` account from `db/security/grants.sql`, PHP 8.3 serving requests in parallel (8 workers) and MariaDB 10.11:

- **Two climbers save a new session at the same moment** (two browser contexts, `yangalex` and `beta_ben`, Save pressed together). Both sessions were saved with different IDs (34 and 35) from `AUTO_INCREMENT`. Each climber's history showed only their own session, and opening the other climber's session returned 404.
- **Twelve saves on the same session and problem at once** (same climber, as if two phones were logging together). All twelve succeeded, and the attempts were numbered 1 to 13 with no duplicates or gaps. Add Attempt locks the session row with `SELECT … FOR UPDATE` inside its transaction, so the saves take turns when working out the next AttemptNumber.
- **Two tabs, one session**: the stale-tab deletes described in §2d were refused by `trg_attempt_bd_keep_last` with the rule 6 and rule 9 messages. A tab that deletes an attempt already removed by the other tab shows "That attempt was already deleted, maybe in another tab." instead of an error.

On the real host this test should be repeated over the ngrok link, from two browsers on two different laptops (or a laptop and a phone), with screenshots. Suggested steps: both log in as different climbers and save a session at the same time; then both open the same climber's session and press Save on Add Attempt together; then refresh Session Detail and show the attempt numbers.
