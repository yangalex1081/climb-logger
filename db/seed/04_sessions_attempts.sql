-- =============================================================================
-- Climb Logger  --  db/seed/04_sessions_attempts.sql
-- =============================================================================
-- Purpose   : Seed rows for climbing sessions and attempts.
-- Owner     : Chenyue Han (ch5085)
-- Tables    : SESSION, ATTEMPT
-- Run after : all of db/schema/, then db/seed/01 through db/seed/03
--             (SESSION rows reference USER and LOCATION rows;
--              ATTEMPT rows reference SESSION and PROBLEM rows)
-- Rules     : M1 rules 4-10 (SESSION, ATTEMPT) and 15 (removed problems)
-- Notes     : Reserved IDs (README): SessionID 1-30, AttemptID 1-100.
--             At least 10 realistic rows per table.
--             Feeling is 1-5 (rule 5); Outcome is flash / send / fall /
--             project (rule 10).
--             EVERY session needs at least one attempt (rule 6).
--             Each attempt's problem must be at its session's location
--             (rule 8), and the session date must not be after that
--             problem's RemovedDate (rule 15) -- check db/seed/03 first.
--             AttemptNumber restarts at 1 for each (Session, Problem) and
--             counts up with no gaps (rule 9).
--             A climber may log more than one session on the same date.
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
-- Only Chenyue Han edits this file. Pull before you start writing.
-- =============================================================================

-- Write your SQL for this file below this line.

-- SESSION: 30 rows. Users 1-12 are Alex's USER seed; locations 1-10 and
-- problems 1-40 are Peijie's. Several users, several gyms, one user (5) with
-- two sessions on the same date (2026-11-04).
INSERT INTO `SESSION`
    (SessionID, UserID, LocationID, SessionDate, Feeling, SessionNotes)
VALUES
    (1, 1, 1, '2026-10-03', 3, 'First time at VITAL Brooklyn; just warming up.'),
    (2, 2, 2, '2026-10-09', 4, NULL),
    (3, 3, 3, '2026-10-07', 2, 'Tired after work, skin felt thin.'),
    (4, 4, 4, '2026-10-10', 5, 'Great flow day.'),
    (5, 1, 5, '2026-10-05', 3, NULL),
    (6, 5, 8, '2026-10-12', 4, 'Rope night with a friend.'),
    (7, 6, 9, '2026-10-12', 3, NULL),
    (8, 2, 3, '2026-10-19', 4, 'Started working the V5 dyno.'),
    (9, 7, 6, '2026-10-13', 2, 'Low energy.'),
    (10, 8, 7, '2026-10-16', 4, NULL),
    (11, 1, 1, '2026-10-24', 4, 'Pinch Point is the new project.'),
    (12, 3, 2, '2026-10-17', 3, NULL),
    (13, 9, 10, '2026-10-18', 5, 'First visit to Columbia.'),
    (14, 4, 4, '2026-10-25', 3, 'Easy Metro comes down today, one last lap.'),
    (15, 5, 8, '2026-10-26', 4, NULL),
    (16, 10, 5, '2026-10-27', 4, 'Last chance on State of Flow before it is removed.'),
    (17, 2, 3, '2026-10-28', 5, 'Dyno finally stuck.'),
    (18, 6, 9, '2026-10-29', 3, NULL),
    (19, 7, 6, '2026-10-30', 4, NULL),
    (20, 1, 1, '2026-10-31', 4, 'Crimp Current is being stripped tonight; sent it on the last day.'),
    (21, 11, 7, '2026-11-01', 2, NULL),
    (22, 9, 10, '2026-11-01', 4, NULL),
    (23, 12, 2, '2026-11-01', 3, 'Roof Garden gets removed today.'),
    (24, 8, 7, '2026-11-02', 5, 'Needle Jump got the better of me.'),
    (25, 3, 3, '2026-11-03', 3, NULL),
    (26, 5, 6, '2026-11-04', 4, 'Two gyms in one day -- LES first.'),
    (27, 5, 7, '2026-11-04', 2, 'Second session of the day at West Harlem; hands were done.'),
    (28, 4, 4, '2026-11-05', 5, NULL),
    (29, 1, 1, '2026-11-06', 5, 'Sent Pinch Point after three sessions on it!'),
    (30, 10, 5, '2026-11-07', 3, NULL);

-- ATTEMPT: 100 rows. Every session has >= 1 attempt (rule 6); each problem is at
-- its session's location (rule 8); AttemptNumber counts 1, 2, 3... per
-- (session, problem) with no gaps (rule 9); removed problems 3, 8, 13, 19 are
-- only attempted on or before their RemovedDate (rule 15).
-- Stories: user 1 works problem 4 over sessions 11, 20, 29 and finally sends it;
-- user 2 works the V5 dyno (problem 10) over sessions 8 and 17.
INSERT INTO ATTEMPT
    (AttemptID, SessionID, ProblemID, AttemptNumber, Outcome, AttemptNotes)
VALUES
    (1, 1, 1, 1, 'flash', NULL),
    (2, 1, 3, 1, 'fall', NULL),
    (3, 1, 3, 2, 'project', NULL),
    (4, 2, 5, 1, 'send', NULL),
    (5, 2, 7, 1, 'fall', NULL),
    (6, 2, 7, 2, 'send', NULL),
    (7, 3, 9, 1, 'fall', NULL),
    (8, 3, 9, 2, 'send', NULL),
    (9, 3, 11, 1, 'send', NULL),
    (10, 4, 13, 1, 'flash', NULL),
    (11, 4, 15, 1, 'fall', NULL),
    (12, 4, 15, 2, 'send', NULL),
    (13, 5, 17, 1, 'send', NULL),
    (14, 5, 19, 1, 'fall', NULL),
    (15, 5, 19, 2, 'send', NULL),
    (16, 6, 29, 1, 'send', NULL),
    (17, 6, 30, 1, 'fall', NULL),
    (18, 6, 30, 2, 'send', NULL),
    (19, 7, 33, 1, 'fall', 'Slipped off the arete.'),
    (20, 7, 33, 2, 'fall', NULL),
    (21, 7, 33, 3, 'send', NULL),
    (22, 7, 34, 1, 'fall', NULL),
    (23, 8, 9, 1, 'send', NULL),
    (24, 8, 10, 1, 'fall', NULL),
    (25, 8, 10, 2, 'fall', NULL),
    (26, 8, 10, 3, 'project', NULL),
    (27, 9, 21, 1, 'fall', NULL),
    (28, 9, 21, 2, 'send', NULL),
    (29, 9, 22, 1, 'fall', NULL),
    (30, 9, 22, 2, 'fall', NULL),
    (31, 10, 25, 1, 'flash', NULL),
    (32, 10, 27, 1, 'fall', NULL),
    (33, 10, 27, 2, 'fall', NULL),
    (34, 10, 27, 3, 'send', NULL),
    (35, 11, 4, 1, 'fall', 'Cannot reach the second pinch.'),
    (36, 11, 4, 2, 'fall', NULL),
    (37, 11, 4, 3, 'project', NULL),
    (38, 11, 2, 1, 'send', NULL),
    (39, 12, 5, 1, 'flash', NULL),
    (40, 12, 6, 1, 'fall', NULL),
    (41, 12, 6, 2, 'send', NULL),
    (42, 13, 37, 1, 'send', NULL),
    (43, 13, 38, 1, 'fall', NULL),
    (44, 13, 38, 2, 'send', NULL),
    (45, 14, 13, 1, 'send', NULL),
    (46, 14, 16, 1, 'fall', NULL),
    (47, 14, 16, 2, 'fall', NULL),
    (48, 14, 16, 3, 'project', NULL),
    (49, 15, 30, 1, 'send', NULL),
    (50, 15, 32, 1, 'fall', NULL),
    (51, 15, 32, 2, 'fall', NULL),
    (52, 15, 32, 3, 'fall', NULL),
    (53, 16, 19, 1, 'send', NULL),
    (54, 16, 18, 1, 'fall', NULL),
    (55, 16, 18, 2, 'fall', NULL),
    (56, 16, 18, 3, 'send', NULL),
    (57, 17, 10, 1, 'fall', NULL),
    (58, 17, 10, 2, 'send', 'Committed to the dyno properly.'),
    (59, 17, 12, 1, 'fall', NULL),
    (60, 17, 12, 2, 'project', NULL),
    (61, 18, 34, 1, 'fall', NULL),
    (62, 18, 34, 2, 'send', NULL),
    (63, 18, 36, 1, 'fall', NULL),
    (64, 18, 36, 2, 'fall', NULL),
    (65, 19, 22, 1, 'send', NULL),
    (66, 19, 23, 1, 'fall', NULL),
    (67, 19, 23, 2, 'project', NULL),
    (68, 20, 3, 1, 'send', 'Stuck the crimp sequence.'),
    (69, 20, 4, 1, 'fall', NULL),
    (70, 20, 4, 2, 'project', NULL),
    (71, 21, 25, 1, 'flash', NULL),
    (72, 21, 28, 1, 'fall', NULL),
    (73, 21, 28, 2, 'fall', NULL),
    (74, 22, 38, 1, 'send', NULL),
    (75, 22, 40, 1, 'fall', NULL),
    (76, 22, 40, 2, 'send', NULL),
    (77, 23, 8, 1, 'fall', NULL),
    (78, 23, 8, 2, 'send', NULL),
    (79, 23, 6, 1, 'send', NULL),
    (80, 24, 27, 1, 'send', NULL),
    (81, 24, 28, 1, 'fall', NULL),
    (82, 24, 28, 2, 'fall', NULL),
    (83, 24, 28, 3, 'send', NULL),
    (84, 25, 11, 1, 'flash', NULL),
    (85, 25, 12, 1, 'fall', NULL),
    (86, 25, 12, 2, 'project', NULL),
    (87, 26, 21, 1, 'flash', NULL),
    (88, 26, 24, 1, 'fall', NULL),
    (89, 26, 24, 2, 'fall', NULL),
    (90, 26, 24, 3, 'project', NULL),
    (91, 27, 26, 1, 'send', NULL),
    (92, 27, 27, 1, 'fall', NULL),
    (93, 27, 27, 2, 'send', NULL),
    (94, 28, 14, 1, 'flash', NULL),
    (95, 28, 16, 1, 'fall', NULL),
    (96, 28, 16, 2, 'send', NULL),
    (97, 29, 4, 1, 'fall', NULL),
    (98, 29, 4, 2, 'send', 'Everything clicked.'),
    (99, 30, 20, 1, 'fall', NULL),
    (100, 30, 20, 2, 'send', NULL);
