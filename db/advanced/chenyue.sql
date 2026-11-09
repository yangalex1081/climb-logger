-- =============================================================================
-- Climb Logger  --  db/advanced/chenyue.sql
-- =============================================================================
-- Purpose   : Advanced feature owned by Chenyue Han -- a trigger, function,
--             stored procedure or CHECK constraint.
-- Owner     : Chenyue Han (ch5085)
-- Tables    : primarily SESSION, ATTEMPT; may touch others if the rule spans
--             tables
-- Run after : all of db/schema/ and all of db/seed/ (reset.sh handles this)
-- Rules     : see the Enforcement table in README.md
-- Notes     : MySQL/MariaDB has no ASSERTION. Milestone 1 already set the plan:
--             a TRIGGER for rule 8 (an attempt's problem must be at its
--             session's location) plus CHECK constraints for the value-list,
--             range and date-order rules. That is already two different
--             types, so the requirement is met -- coordinate in chat so we
--             do not write the same one twice.
--             Still unclaimed if you want a procedure or function: rule 6
--             (a session must keep >= 1 attempt), rule 9's sequential
--             numbering, rule 15 (no attempt in a session dated after the
--             problem's RemovedDate), rule 23's if-and-only-if.
--             reset.sh runs these AFTER db/seed/, so any CHECK you add must
--             already be satisfied by every seed row, and a trigger will not
--             fire for rows that were inserted before it existed.
--             db/export.sh dumps with --routines --triggers, so whatever you
--             create here lands in COMMANDS.sql automatically.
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

-- Triggers on ATTEMPT enforcing the rules keys and CHECKs cannot express:
--   rule 8   attempt's problem must be at the session's location
--   rule 15  no attempt on a problem in a session dated after its RemovedDate
--   rule 9   AttemptNumber is the next number for (session, problem): 1, 2, 3...
--   rule 6   the last attempt of a session cannot be deleted
-- Rule 6 is also kept by the app saving a session together with its first
-- attempt in one transaction (docs/ui.md); a trigger cannot stop a session
-- from being inserted empty. Deleting a whole SESSION still works: the
-- ON DELETE CASCADE removal of its attempts does not fire these triggers.
-- Runs after db/seed/, so the seed rows are not checked by the triggers (they
-- were checked against the same rules when the seed was written).

DROP TRIGGER IF EXISTS trg_attempt_bi_rules;
DROP TRIGGER IF EXISTS trg_attempt_bu_rules;
DROP TRIGGER IF EXISTS trg_attempt_bd_keep_last;

DELIMITER //

CREATE TRIGGER trg_attempt_bi_rules
BEFORE INSERT ON ATTEMPT
FOR EACH ROW
BEGIN
    DECLARE s_loc INT;
    DECLARE s_date DATE;
    DECLARE p_loc INT;
    DECLARE p_removed DATE;
    DECLARE next_no INT;

    SELECT LocationID, SessionDate INTO s_loc, s_date
      FROM `SESSION` WHERE SessionID = NEW.SessionID;
    SELECT LocationID, RemovedDate INTO p_loc, p_removed
      FROM PROBLEM WHERE ProblemID = NEW.ProblemID;

    -- a missing session or problem is reported by the foreign keys instead
    IF s_loc IS NOT NULL AND p_loc IS NOT NULL THEN
        IF p_loc <> s_loc THEN                                        -- rule 8
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Rule 8: the problem is not at the session''s location';
        END IF;
        IF p_removed IS NOT NULL AND s_date > p_removed THEN          -- rule 15
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Rule 15: the problem was removed before this session';
        END IF;
    END IF;

    SELECT COALESCE(MAX(AttemptNumber), 0) + 1 INTO next_no           -- rule 9
      FROM ATTEMPT
     WHERE SessionID = NEW.SessionID AND ProblemID = NEW.ProblemID;
    IF NEW.AttemptNumber <> next_no THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rule 9: AttemptNumber must be the next number for this session and problem';
    END IF;
END//

-- Only Outcome and AttemptNotes may change. Moving an attempt to another
-- session or problem, or renumbering it, could break rules 6, 8, 9 and 15, so
-- it is refused: delete the latest attempt and add it again instead.
CREATE TRIGGER trg_attempt_bu_rules
BEFORE UPDATE ON ATTEMPT
FOR EACH ROW
BEGIN
    IF NEW.SessionID <> OLD.SessionID
       OR NEW.ProblemID <> OLD.ProblemID
       OR NEW.AttemptNumber <> OLD.AttemptNumber THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Only Outcome and AttemptNotes of an attempt can be changed';
    END IF;
END//

CREATE TRIGGER trg_attempt_bd_keep_last
BEFORE DELETE ON ATTEMPT
FOR EACH ROW
BEGIN
    IF (SELECT COUNT(*) FROM ATTEMPT WHERE SessionID = OLD.SessionID) = 1 THEN   -- rule 6
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rule 6: a session must keep at least one attempt; delete the session instead';
    END IF;
    IF OLD.AttemptNumber < (SELECT MAX(AttemptNumber) FROM ATTEMPT        -- rule 9
                             WHERE SessionID = OLD.SessionID
                               AND ProblemID = OLD.ProblemID) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rule 9: only the latest attempt on a problem can be deleted (no gaps)';
    END IF;
END//

DELIMITER ;
