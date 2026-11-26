# Climb Logger — Final Relational Schema

Notation: <u>underline</u> = primary key, `@` = foreign key.

## Relations

USER(<u>UserID</u>, Username, FirstName, LastName, Phone, Email, PasswordHash, DOB, Weight, Height, Wingspan)

LOCATION(<u>LocationID</u>, Name, LocationType, Street, City, State, Country, Phone, Email)

GRADE(<u>GradeID</u>, VScale, YDS, FrenchGrade)

PROBLEM(<u>ProblemID</u>, @LocationID, @GradeID, Name, Style, Colour, SetDate, RemovedDate)

TAG(<u>TagID</u>, TagName)

PROBLEM_TAG(<u>@ProblemID</u>, <u>@TagID</u>) — composite PK

SESSION(<u>SessionID</u>, @UserID, @LocationID, SessionDate, Feeling, SessionNotes)

ATTEMPT(<u>AttemptID</u>, @SessionID, @ProblemID, AttemptNumber, Outcome, AttemptNotes)

GEAR(<u>GearID</u>, GearType, Brand, Model, Cost)

USER_GEAR(<u>UserGearID</u>, @GearID, @UserID, PurchaseDate, RetiredDate)

GOAL(<u>GoalID</u>, @UserID, @GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt)

## Plain-text copy (for pasting into the report)

```
USER(UserID, Username, FirstName, LastName, Phone, Email, PasswordHash, DOB, Weight, Height, Wingspan)
LOCATION(LocationID, Name, LocationType, Street, City, State, Country, Phone, Email)
GRADE(GradeID, VScale, YDS, FrenchGrade)
PROBLEM(ProblemID, @LocationID, @GradeID, Name, Style, Colour, SetDate, RemovedDate)
TAG(TagID, TagName)
PROBLEM_TAG(@ProblemID, @TagID)  -- composite PK
SESSION(SessionID, @UserID, @LocationID, SessionDate, Feeling, SessionNotes)
ATTEMPT(AttemptID, @SessionID, @ProblemID, AttemptNumber, Outcome, AttemptNotes)
GEAR(GearID, GearType, Brand, Model, Cost)
USER_GEAR(UserGearID, @GearID, @UserID, PurchaseDate, RetiredDate)
GOAL(GoalID, @UserID, @GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt)
```

Underline = primary key, `@` = foreign key.

This matches the Schema Statement in `Milestone_1.pdf` attribute by attribute, with one Milestone 4 addition: **`USER.PasswordHash`** (Nov 24), because the app has to authenticate returning users. It stores a bcrypt hash from PHP's `password_hash()`, never the password. If the schema ever needs to change again, change it here first.

## Composite attributes

Two attributes were modelled as composite in Milestone 1 and are flattened into separate columns here, because we query their components separately:

- `USER.Name` → `FirstName`, `LastName`
- `LOCATION.Address` → `Street`, `City`, `State`, `Country`

## Relationships

| Relationship | Cardinality | Notes |
| --- | --- | --- |
| USER — SESSION | 1:N | A User has zero or many Sessions; a Session has exactly one User |
| LOCATION — SESSION | 1:N | A Location hosts zero or many Sessions |
| LOCATION — PROBLEM | 1:N | A Problem belongs to exactly one Location |
| GRADE — PROBLEM | 1:N | A Problem has exactly one Grade |
| SESSION — ATTEMPT | 1:N | A Session has **one** or many Attempts (never zero) |
| PROBLEM — ATTEMPT | 1:N | A Problem has zero or many Attempts |
| PROBLEM — TAG | M:N | Resolved by the associative entity PROBLEM_TAG |
| USER — GEAR | M:N | Resolved by the associative entity USER_GEAR |
| USER — GOAL | 1:N | A Goal belongs to exactly one User |
| GRADE — GOAL | 1:N | A Goal targets exactly one Grade |

Why the two associative entities exist: **PROBLEM_TAG** resolves a plain M:N relationship, while **USER_GEAR** carries its own attributes — a user may own several copies of the same gear product, and each copy needs its own `PurchaseDate` and `RetiredDate`. **GRADE** is a separate table so grade information is shared across Problems and Goals instead of duplicated.

## ERD

![Climb Logger ERD](erd.png)

*Final ERD for Milestone 4: the Milestone 1 diagram, redrawn with `USER.PasswordHash`. It is generated from [`erd_build.py`](erd_build.py) into `erd.svg`; `erd.png` is a 2x render of that SVG. To change it, edit the script, run `python3 docs/erd_build.py`, and re-render the PNG.*

## File ownership

| Tables | Schema file | Data file | Owner |
| --- | --- | --- | --- |
| USER, GEAR, USER_GEAR | `schema/01_users_gear.sql` | `data/01_users_gear.sql` | Alex |
| GRADE, GOAL | `schema/02_grades_goals.sql` | `data/02_grades_goals.sql` | Kushaal |
| LOCATION, PROBLEM, TAG, PROBLEM_TAG | `schema/03_locations_problems.sql` | `data/03_locations_problems.sql` | Peijie |
| SESSION, ATTEMPT | `schema/04_sessions_attempts.sql` | `data/04_sessions_attempts.sql` | Chenyue |
