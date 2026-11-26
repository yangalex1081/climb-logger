-- =============================================================================
-- Climb Logger  --  db/schema/04_sessions_attempts.sql
-- =============================================================================
-- Purpose   : Table definitions for climbing sessions and the individual
--             attempts in them.
-- Owner     : Chenyue Han (ch5085)
-- Tables    : SESSION, ATTEMPT
-- Run after : db/schema/01 through db/schema/03
--             (SESSION.UserID -> USER, SESSION.LocationID -> LOCATION,
--              ATTEMPT.ProblemID -> PROBLEM)
-- Rules     : M1 rules 4-10 (SESSION, ATTEMPT) and 15 (removed problems)
-- Notes     : ATTEMPT is the deepest child in the schema -- every other table
--             must
--             already exist before this file runs.
--             Feeling is an integer 1-5 (rule 5); Outcome in (flash, send,
--             fall, project) (rule 10).
--             (SessionID, ProblemID, AttemptNumber) must be UNIQUE (rule 9).
--             Rule 6 (a session must keep >= 1 attempt) and rule 8 (the
--             attempt's problem must be at the session's location) cannot be
--             done with keys -- see db/advanced/.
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
--
-- Milestone 4 change: SessionID and AttemptID are AUTO_INCREMENT, so the app
-- never picks an ID itself (MAX(ID) + 1 in PHP would collide when two
-- climbers save at the same moment). The seed still inserts explicit IDs;
-- new rows continue after the highest one.

-- -----------------------------------------------------------------------------
-- SESSION: one climbing session by one user at one location (rule 4).
-- Several sessions on the same date are allowed, so SessionDate is not unique.
-- Rule 6 (>= 1 attempt per session) cannot be a key; see db/advanced/.
-- -----------------------------------------------------------------------------
CREATE TABLE `SESSION` (
    SessionID    INT          NOT NULL AUTO_INCREMENT,
    UserID       INT          NOT NULL,
    LocationID   INT          NOT NULL,
    SessionDate  DATE         NOT NULL,
    Feeling      TINYINT      NOT NULL,
    SessionNotes TEXT         NULL,
    CONSTRAINT pk_session PRIMARY KEY (SessionID),
    CONSTRAINT fk_session_user
        FOREIGN KEY (UserID) REFERENCES `USER` (UserID),
    CONSTRAINT fk_session_location
        FOREIGN KEY (LocationID) REFERENCES LOCATION (LocationID),
    CONSTRAINT chk_session_feeling
        CHECK (Feeling BETWEEN 1 AND 5),                       -- rule 5
    INDEX idx_session_user_date (UserID, SessionDate),         -- Session History
    INDEX idx_session_location (LocationID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- ATTEMPT: one try on one problem inside one session (rule 7).
-- Deleting a session deletes its attempts (the app deletes a whole session
-- rather than its last attempt). Deleting a problem is blocked while attempts
-- reference it -- removed problems are kept via RemovedDate (rule 15).
-- Rule 8 (problem is at the session's location) is a trigger in db/advanced/.
-- -----------------------------------------------------------------------------
CREATE TABLE ATTEMPT (
    AttemptID     INT         NOT NULL AUTO_INCREMENT,
    SessionID     INT         NOT NULL,
    ProblemID     INT         NOT NULL,
    AttemptNumber INT         NOT NULL,
    Outcome       VARCHAR(10) NOT NULL,
    AttemptNotes  TEXT        NULL,
    CONSTRAINT pk_attempt PRIMARY KEY (AttemptID),
    CONSTRAINT fk_attempt_session
        FOREIGN KEY (SessionID) REFERENCES `SESSION` (SessionID)
        ON DELETE CASCADE,
    CONSTRAINT fk_attempt_problem
        FOREIGN KEY (ProblemID) REFERENCES PROBLEM (ProblemID),
    CONSTRAINT uq_attempt_session_problem_number
        UNIQUE (SessionID, ProblemID, AttemptNumber),          -- rule 9
    CONSTRAINT chk_attempt_number
        CHECK (AttemptNumber >= 1),                            -- rule 9
    CONSTRAINT chk_attempt_outcome
        CHECK (Outcome IN ('flash', 'send', 'fall', 'project')), -- rule 10
    INDEX idx_attempt_problem (ProblemID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
