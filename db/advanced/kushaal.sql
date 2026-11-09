-- =============================================================================
-- Climb Logger  --  db/advanced/kushaal.sql
-- =============================================================================
-- Purpose   : Keep goal styles and their shared grades compatible.
-- Owner     : Kushaal Latupalli (krl6958)
-- Tables    : GRADE, GOAL (PROBLEM also references GRADE)
-- Run after : all of db/schema/ and all of db/seed/ (reset.sh handles this)
-- Rules     : Rule 13 (grade scale per style) and the goal creation date
--             shown read-only in the Milestone 2 Update Goal screen.
-- Notes     : The schema already checks grade labels, goal status,
--             achievement dates, and target dates. These triggers apply to
--             writes made after the seed data has loaded.
-- =============================================================================

DROP TRIGGER IF EXISTS trg_goal_bi_grade_style;
DROP TRIGGER IF EXISTS trg_goal_bu_rules;
DROP TRIGGER IF EXISTS trg_grade_bu_keep_scale;

DELIMITER //

-- Boulder goals use V-scale grades. Sport and trad goals use route grades.
-- Lock the grade during validation so a concurrent edit cannot change its
-- scale before the goal write finishes. The FK handles a missing grade.
CREATE TRIGGER trg_goal_bi_grade_style
BEFORE INSERT ON GOAL
FOR EACH ROW
BEGIN
    DECLARE grade_is_boulder BOOLEAN DEFAULT NULL;

    SELECT VScale IS NOT NULL INTO grade_is_boulder
      FROM GRADE WHERE GradeID = NEW.GradeID
      LOCK IN SHARE MODE;

    IF (NEW.TargetStyle = 'boulder' AND NOT grade_is_boulder)
       OR (NEW.TargetStyle IN ('sport', 'trad') AND grade_is_boulder) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'GOAL grade must match the target style';
    END IF;
END//

CREATE TRIGGER trg_goal_bu_rules
BEFORE UPDATE ON GOAL
FOR EACH ROW
BEGIN
    DECLARE grade_is_boulder BOOLEAN DEFAULT NULL;

    IF NEW.CreatedAt <> OLD.CreatedAt THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'GOAL.CreatedAt cannot be changed';
    END IF;

    IF NEW.GradeID <> OLD.GradeID OR NEW.TargetStyle <> OLD.TargetStyle THEN
        SELECT VScale IS NOT NULL INTO grade_is_boulder
          FROM GRADE WHERE GradeID = NEW.GradeID
          LOCK IN SHARE MODE;

        IF (NEW.TargetStyle = 'boulder' AND NOT grade_is_boulder)
           OR (NEW.TargetStyle IN ('sport', 'trad') AND grade_is_boulder) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'GOAL grade must match the target style';
        END IF;
    END IF;
END//

-- Labels can be corrected within the same scale. A referenced grade cannot
-- switch between boulder and route scales because its users keep their style.
-- Use locking reads to see references committed after this transaction began.
CREATE TRIGGER trg_grade_bu_keep_scale
BEFORE UPDATE ON GRADE
FOR EACH ROW
BEGIN
    IF (NEW.VScale IS NULL) <> (OLD.VScale IS NULL) THEN
        IF EXISTS (SELECT 1 FROM GOAL WHERE GradeID = OLD.GradeID LOCK IN SHARE MODE)
           OR EXISTS (SELECT 1 FROM PROBLEM WHERE GradeID = OLD.GradeID LOCK IN SHARE MODE) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Cannot change the scale of a grade used by a goal or problem';
        END IF;
    END IF;
END//

DELIMITER ;
