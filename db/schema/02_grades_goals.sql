-- =============================================================================
-- Climb Logger  --  db/schema/02_grades_goals.sql
-- =============================================================================
-- Purpose   : Table definitions for the grading system and the goals climbers
--             set.
-- Owner     : Kushaal Latupalli (krl6958)
-- Tables    : GRADE, GOAL
-- Run after : db/schema/01_users_gear.sql  (GOAL.UserID -> USER.UserID)
-- Rules     : M1 rules 13 (grade per style), 21-24 (GOAL)
-- Notes     : GRADE is a parent of both PROBLEM (db/schema/03) and GOAL, so
--             define
--             GRADE before GOAL in this file.
--             A GRADE row only carries the scales that apply to it, so VScale,
--             YDS and FrenchGrade are all nullable (rule 13).
--             GOAL: Status in (active, achieved, abandoned) (rule 22);
--             AchievedDate non-null IF AND ONLY IF Status = 'achieved'
--             (rule 23); TargetDate cannot precede the creation date (rule 24).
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

CREATE TABLE GRADE (
    GradeID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    VScale VARCHAR(10),
    YDS VARCHAR(10),
    FrenchGrade VARCHAR(10),
    CONSTRAINT chk_grade_scale CHECK (
        (VScale IS NOT NULL AND YDS IS NULL AND FrenchGrade IS NULL)
        OR (VScale IS NULL AND (YDS IS NOT NULL OR FrenchGrade IS NOT NULL))
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE GOAL (
    GoalID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    UserID INT NOT NULL,
    GradeID INT NOT NULL,
    TargetStyle VARCHAR(10) NOT NULL,
    TargetDate DATE NOT NULL,
    Status VARCHAR(10) NOT NULL,
    AchievedDate DATE,
    CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_goal_user FOREIGN KEY (UserID) REFERENCES `USER` (UserID),
    CONSTRAINT fk_goal_grade FOREIGN KEY (GradeID) REFERENCES GRADE (GradeID),
    CONSTRAINT chk_goal_style CHECK (TargetStyle IN ('boulder', 'sport', 'trad')),
    CONSTRAINT chk_goal_status CHECK (Status IN ('active', 'achieved', 'abandoned')),
    CONSTRAINT chk_goal_achieved_date CHECK (
        (Status = 'achieved' AND AchievedDate IS NOT NULL)
        OR (Status <> 'achieved' AND AchievedDate IS NULL)
    ),
    CONSTRAINT chk_goal_target_date CHECK (TargetDate >= DATE(CreatedAt))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
