-- =============================================================================
-- Climb Logger  --  db/seed/02_grades_goals.sql
-- =============================================================================
-- Purpose   : Seed rows for the grading system and climber goals.
-- Owner     : Kushaal Latupalli (krl6958)
-- Tables    : GRADE, GOAL
-- Run after : all of db/schema/, then db/seed/01_users_gear.sql
--             (GOAL rows reference USER rows)
-- Rules     : M1 rules 13 (grade per style), 21-24 (GOAL)
-- Notes     : Reserved IDs (README): GradeID 1-17, GoalID 1-15.
--             At least 10 realistic rows per table.
--             Each GRADE row is ONE difficulty level, labelled only in the
--             systems that apply: a boulder row has VScale and NULL YDS /
--             FrenchGrade, a route row has YDS and/or FrenchGrade and NULL
--             VScale (rule 13). Never mix scales in one row.
--             GOAL: TargetStyle in (boulder, sport, trad) and the grade must
--             match the style. Status in (active, achieved, abandoned).
--             AchievedDate set if and only if Status = 'achieved' (rule 23).
--             TargetDate >= CreatedAt (rule 24); a target date in the past is
--             fine and does NOT change Status (see docs/ui.md).
--
-- Import order -- what ./db/reset.sh runs, from the repo root:
--   1. db/schema/*.sql   (sorted: 01 -> 04)
--   2. db/seed/*.sql     (sorted: 01 -> 04)
--   3. db/advanced/*.sql (sorted by name)
--   db/queries/*.sql is NOT imported by reset.sh -- run those by hand.
--
-- Fresh-import test, BEFORE every push:
--   git pull  &&  ./db/reset.sh      <- must finish with zero errors
--
-- Only Kushaal Latupalli edits this file. Pull before you start writing.
-- =============================================================================

-- Write your SQL for this file below this line.

-- GRADE: IDs 1-14. Includes every V-scale and YDS label used by PROBLEM.
-- French labels are approximate route equivalents from the UIAA chart:
-- https://www.theuiaa.org/documents/sport/THE-SCALES-OF-DIFFICULTY-IN-CLIMBING_p1b.pdf
INSERT INTO GRADE
    (GradeID, VScale, YDS, FrenchGrade)
VALUES
    (1,  'V0', NULL,    NULL),
    (2,  'V1', NULL,    NULL),
    (3,  'V2', NULL,    NULL),
    (4,  'V3', NULL,    NULL),
    (5,  'V4', NULL,    NULL),
    (6,  'V5', NULL,    NULL),
    (7,  'V6', NULL,    NULL),
    (8,  NULL, '5.7',   '4'),
    (9,  NULL, '5.8',   '4+'),
    (10, NULL, '5.9',   '5c'),
    (11, NULL, '5.10a', '6a'),
    (12, NULL, '5.10b', '6a+'),
    (13, NULL, '5.11a', '6c'),
    (14, NULL, '5.12a', '7b');

-- GOAL: IDs 1-12. Users come from db/seed/01_users_gear.sql.
-- User 1 achieved their V6 at Pinch Point on Nov 6. Their Oct 31 sport
-- target is overdue and still active because status changes are manual.
-- Only achieved goals have an AchievedDate (rule 23).
INSERT INTO GOAL
    (GoalID, UserID, GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt)
VALUES
    (1,  1, 7,  'boulder', '2026-11-30', 'achieved',  '2026-11-06', '2026-10-24 18:00:00'),
    (2,  1, 13, 'sport',   '2026-10-31', 'active',    NULL,         '2026-10-05 20:15:00'),
    (3,  1, 10, 'trad',    '2027-03-31', 'active',    NULL,         '2026-11-07 10:30:00'),
    (4,  2, 6,  'boulder', '2026-11-15', 'achieved',  '2026-10-28', '2026-10-19 19:45:00'),
    (5,  2, 14, 'sport',   '2026-12-31', 'active',    NULL,         '2026-10-28 21:00:00'),
    (6,  3, 14, 'sport',   '2026-11-30', 'active',    NULL,         '2026-10-07 19:30:00'),
    (7,  4, 5,  'boulder', '2026-11-30', 'achieved',  '2026-11-05', '2026-10-25 17:00:00'),
    (8,  5, 7,  'boulder', '2026-11-01', 'abandoned', NULL,         '2026-10-12 18:30:00'),
    (9,  6, 13, 'sport',   '2026-11-30', 'achieved',  '2026-10-29', '2026-10-12 19:00:00'),
    (10, 7, 6,  'boulder', '2026-12-15', 'active',    NULL,         '2026-10-13 20:30:00'),
    (11, 8, 9,  'trad',    '2026-11-30', 'abandoned', NULL,         '2026-09-28 09:15:00'),
    (12, 9, 12, 'sport',   '2026-12-31', 'active',    NULL,         '2026-11-01 19:20:00');
