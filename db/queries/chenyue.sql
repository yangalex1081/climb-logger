-- =============================================================================
-- Climb Logger  --  db/queries/chenyue.sql
-- =============================================================================
-- Purpose   : Report and app queries owned by Chenyue Han.
-- Owner     : Chenyue Han (ch5085)
-- Tables    : any table (joins across the whole schema are expected)
-- Run after : a successful ./db/reset.sh (schema + seed + advanced all loaded)
-- Rules     : screens these queries back (M2): New Session, Add Attempt,
--             Session Detail,
--             Session History
-- Notes     : Not imported by reset.sh. Run these by hand in phpMyAdmin's SQL
--             tab
--             or with `mysql climb_logger < db/queries/<you>.sql` once reset.sh
--             has succeeded. Comment what question each query answers and
--             which report line or app screen it supports -- the screens you
--             own are listed in docs/ui.md. db/export.sh appends this file to
--             COMMANDS.sql, since mysqldump does not capture queries.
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

-- Parameters: set these first (mysql client / phpMyAdmin SQL tab keep them for
-- the whole session). The values match rows in the seed data.
SET @user_id    = 1;            -- the signed-in climber
SET @session_id = 29;           -- a session at location 1 (VITAL Brooklyn)
SET @problem_id = 4;            -- Pinch Point, at location 1

-- =============================================================================
-- NEW SESSION (screen)
-- =============================================================================

-- Q1. Location picker: every gym / crag the climber can choose, A-Z.
SELECT LocationID, Name, LocationType, City, State
FROM LOCATION
ORDER BY Name;

-- Q2. Save a new session TOGETHER with its first attempt (rule 6). SessionID
-- and AttemptID are AUTO_INCREMENT; LAST_INSERT_ID() gives the new session's
-- ID for its first attempt. Runs inside a transaction and ends with ROLLBACK
-- so running this file does not change the data; the app COMMITs instead. The
-- triggers in db/advanced/chenyue.sql check rules 8, 9 and 15 on the attempt.
START TRANSACTION;
INSERT INTO `SESSION` (UserID, LocationID, SessionDate, Feeling, SessionNotes)
VALUES (@user_id, 2, '2026-11-08', 4, 'Evening session at Gowanus.');
SET @new_session = LAST_INSERT_ID();
INSERT INTO ATTEMPT (SessionID, ProblemID, AttemptNumber, Outcome, AttemptNotes)
VALUES (@new_session, 5, 1, 'send', NULL);
SELECT s.SessionID, l.Name AS Location, s.SessionDate, s.Feeling, a.ProblemID, a.AttemptNumber, a.Outcome
FROM `SESSION` s
JOIN LOCATION l ON l.LocationID = s.LocationID
JOIN ATTEMPT a  ON a.SessionID = s.SessionID
WHERE s.SessionID = @new_session;
ROLLBACK;

-- =============================================================================
-- ADD ATTEMPT (screen)
-- =============================================================================

-- Q3. Problem picker: only CURRENT problems (RemovedDate IS NULL) at the
-- session's location (rules 8, 15). Boulders show VScale; sport and trad show
-- YDS, or FrenchGrade when there is no YDS (rule 13).
SELECT p.ProblemID, p.Name, p.Style, p.Colour,
       CASE WHEN p.Style = 'boulder' THEN g.VScale
            ELSE COALESCE(g.YDS, g.FrenchGrade) END AS Grade
FROM `SESSION` s
JOIN PROBLEM p ON p.LocationID = s.LocationID
JOIN GRADE g   ON g.GradeID = p.GradeID
WHERE s.SessionID = @session_id
  AND p.RemovedDate IS NULL
ORDER BY p.Style, Grade, p.Name;

-- Q4. AttemptNumber is filled in automatically (rule 9): the next number for
-- this session and problem, 1 when there is no attempt yet.
SELECT COALESCE(MAX(AttemptNumber), 0) + 1 AS NextAttemptNumber
FROM ATTEMPT
WHERE SessionID = @session_id AND ProblemID = @problem_id;

-- Q5. Save the attempt (transaction + ROLLBACK for the same reason as Q2).
-- The session row is locked first (FOR UPDATE), so two saves on the same
-- session at the same moment take turns and cannot both pick the same
-- AttemptNumber.
START TRANSACTION;
SELECT SessionID FROM `SESSION` WHERE SessionID = @session_id AND UserID = @user_id FOR UPDATE;
SET @next_no = (SELECT COALESCE(MAX(AttemptNumber), 0) + 1 FROM ATTEMPT
                WHERE SessionID = @session_id AND ProblemID = @problem_id);
INSERT INTO ATTEMPT (SessionID, ProblemID, AttemptNumber, Outcome, AttemptNotes)
VALUES (@session_id, @problem_id, @next_no, 'fall', 'Test attempt');
SELECT AttemptID, ProblemID, AttemptNumber, Outcome
FROM ATTEMPT
WHERE SessionID = @session_id AND ProblemID = @problem_id
ORDER BY AttemptNumber;
ROLLBACK;

-- =============================================================================
-- SESSION DETAIL (screen)
-- =============================================================================

-- Q6. Header: date, location, feeling, notes, and the three counts. Everything
-- is counted from ATTEMPT rows -- nothing is stored twice. "Sends" are flash
-- or send.
SELECT s.SessionID, s.SessionDate, l.Name AS Location, s.Feeling, s.SessionNotes,
       COUNT(a.AttemptID)                                   AS Attempts,
       COALESCE(SUM(a.Outcome IN ('flash', 'send')), 0)     AS Sends,
       COUNT(DISTINCT a.ProblemID)                          AS DistinctProblems
FROM `SESSION` s
JOIN LOCATION l ON l.LocationID = s.LocationID
LEFT JOIN ATTEMPT a ON a.SessionID = s.SessionID
WHERE s.SessionID = @session_id
GROUP BY s.SessionID, s.SessionDate, l.Name, s.Feeling, s.SessionNotes;

-- Q7. Attempt list in the order they were made.
SELECT a.AttemptID, p.Name AS Problem, p.Style,
       CASE WHEN p.Style = 'boulder' THEN g.VScale
            ELSE COALESCE(g.YDS, g.FrenchGrade) END AS Grade,
       a.AttemptNumber, a.Outcome, a.AttemptNotes
FROM ATTEMPT a
JOIN PROBLEM p ON p.ProblemID = a.ProblemID
JOIN GRADE g   ON g.GradeID = p.GradeID
WHERE a.SessionID = @session_id
ORDER BY a.AttemptID;

-- =============================================================================
-- SESSION HISTORY (screen)
-- =============================================================================

-- Q8. A climber's sessions, newest first, with the same counts as Session
-- Detail. Several sessions on one date are ordered by SessionID.
SELECT s.SessionID, s.SessionDate, l.Name AS Location, s.Feeling,
       COUNT(a.AttemptID)                               AS Attempts,
       COALESCE(SUM(a.Outcome IN ('flash', 'send')), 0) AS Sends,
       COUNT(DISTINCT a.ProblemID)                      AS DistinctProblems
FROM `SESSION` s
JOIN LOCATION l ON l.LocationID = s.LocationID
LEFT JOIN ATTEMPT a ON a.SessionID = s.SessionID
WHERE s.UserID = @user_id
GROUP BY s.SessionID, s.SessionDate, l.Name, s.Feeling
ORDER BY s.SessionDate DESC, s.SessionID DESC;

-- Q9. Same list filtered to one location and a date range (the History
-- filters). Change the three values to try it.
SELECT s.SessionID, s.SessionDate, l.Name AS Location, s.Feeling,
       COUNT(a.AttemptID) AS Attempts
FROM `SESSION` s
JOIN LOCATION l ON l.LocationID = s.LocationID
LEFT JOIN ATTEMPT a ON a.SessionID = s.SessionID
WHERE s.UserID = @user_id
  AND s.LocationID = 1
  AND s.SessionDate BETWEEN '2026-10-01' AND '2026-11-30'
GROUP BY s.SessionID, s.SessionDate, l.Name, s.Feeling
ORDER BY s.SessionDate DESC, s.SessionID DESC;

-- =============================================================================
-- REPORT queries
-- =============================================================================

-- Q10. Progression on one problem across sessions: how many tries it took each
-- time and how it ended (the "several falls, then the send" story).
SELECT s.SessionDate, a.AttemptNumber, a.Outcome
FROM ATTEMPT a
JOIN `SESSION` s ON s.SessionID = a.SessionID
WHERE s.UserID = @user_id AND a.ProblemID = @problem_id
ORDER BY s.SessionDate, s.SessionID, a.AttemptNumber;

-- Q11. Rule 6 check: sessions with no attempts. Must return zero rows.
SELECT s.SessionID
FROM `SESSION` s
LEFT JOIN ATTEMPT a ON a.SessionID = s.SessionID
WHERE a.AttemptID IS NULL;

-- Q12. Rules 8 and 15 check: attempts at the wrong location, or in a session
-- dated after the problem was removed. Must return zero rows.
SELECT a.AttemptID
FROM ATTEMPT a
JOIN `SESSION` s ON s.SessionID = a.SessionID
JOIN PROBLEM p   ON p.ProblemID = a.ProblemID
WHERE p.LocationID <> s.LocationID
   OR (p.RemovedDate IS NOT NULL AND s.SessionDate > p.RemovedDate);

-- =============================================================================
-- EDIT AND DELETE (Session Detail screen)
-- =============================================================================
-- Each one runs inside a transaction and ends with ROLLBACK, like Q2 and Q5, so
-- running this file does not change the data; the app COMMITs instead.

-- Q13. Edit a session: only Feeling and SessionNotes can change. SessionDate
-- and LocationID are fixed once attempts exist, because rules 8 and 15 were
-- checked against them when each attempt was saved. UserID in the WHERE keeps
-- a climber from editing someone else's session. Feeling 1-5 is the CHECK
-- chk_session_feeling (rule 5).
START TRANSACTION;
UPDATE `SESSION`
SET Feeling = 4,
    SessionNotes = 'Sent Pinch Point after three sessions on it. Fingers sore.'
WHERE SessionID = @session_id
  AND UserID = @user_id;
SELECT SessionID, SessionDate, Feeling, SessionNotes
FROM `SESSION`
WHERE SessionID = @session_id;
ROLLBACK;

-- Q14. Edit an attempt: only Outcome and AttemptNotes can change. Changing
-- SessionID, ProblemID or AttemptNumber is refused by trg_attempt_bu_rules.
-- Outcome must be flash/send/fall/project (CHECK chk_attempt_outcome, rule 10).
-- The join on SESSION keeps the edit to the signed-in climber's own attempts.
SET @attempt_id = 97;           -- attempt 1 on Pinch Point in session 29
START TRANSACTION;
UPDATE ATTEMPT a
JOIN `SESSION` s ON s.SessionID = a.SessionID
SET a.Outcome = 'project',
    a.AttemptNotes = 'Worked the crux moves before the real go.'
WHERE a.AttemptID = @attempt_id
  AND s.UserID = @user_id;
SELECT AttemptID, ProblemID, AttemptNumber, Outcome, AttemptNotes
FROM ATTEMPT
WHERE AttemptID = @attempt_id;
ROLLBACK;

-- Q15. Delete an attempt. Only the latest attempt on a problem in a session
-- can go (no gaps, rule 9), and never the last attempt left in the session
-- (rule 6) -- trg_attempt_bd_keep_last refuses both. The app only shows the
-- delete button on the latest attempt for each problem.
SET @attempt_id = 98;           -- attempt 2 (the latest) on Pinch Point, session 29
START TRANSACTION;
DELETE a
FROM ATTEMPT a
JOIN `SESSION` s ON s.SessionID = a.SessionID
WHERE a.AttemptID = @attempt_id
  AND s.UserID = @user_id;
SELECT AttemptID, ProblemID, AttemptNumber, Outcome
FROM ATTEMPT
WHERE SessionID = @session_id
ORDER BY AttemptID;
ROLLBACK;

-- Q16. Delete a whole session. Its attempts go with it through
-- ON DELETE CASCADE on fk_attempt_session, which is also how a session's last
-- attempt is removed (rule 6). The count afterwards must be 0.
START TRANSACTION;
DELETE FROM `SESSION`
WHERE SessionID = @session_id
  AND UserID = @user_id;
SELECT COUNT(*) AS AttemptsLeftForSession
FROM ATTEMPT
WHERE SessionID = @session_id;
ROLLBACK;
