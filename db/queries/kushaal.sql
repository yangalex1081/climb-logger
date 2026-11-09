-- =============================================================================
-- Climb Logger  --  db/queries/kushaal.sql
-- =============================================================================
-- Purpose   : Home, Progress Trends, Goals List, Create Goal, Update Goal
-- Owner     : Kushaal Latupalli (krl6958)
-- Run after : ./db/reset.sh. Run this file in the MySQL client or phpMyAdmin.
-- Notes     : Replace demo parameters with app inputs. The signed-in user ID
--             comes from the app session. Goal writes are rolled back here.
-- =============================================================================

SET @user_id = 1;
SET @as_of_date = '2026-11-08';   -- demo date; Home uses today in the app
SET @home_start = DATE_SUB(@as_of_date, INTERVAL 27 DAY);

-- =============================================================================
-- HOME (screen)
-- =============================================================================

-- Q1. Four-week totals and the best grade flashed or sent on each scale.
-- Rank the number first so V10 beats V9 and 5.10a beats 5.9.
WITH recent_sessions AS (
    SELECT SessionID
    FROM `SESSION`
    WHERE UserID = @user_id
      AND SessionDate BETWEEN @home_start AND @as_of_date
),
recent_attempts AS (
    SELECT a.Outcome, a.ProblemID
    FROM recent_sessions s
    JOIN ATTEMPT a ON a.SessionID = s.SessionID
),
successful_grades AS (
    SELECT DISTINCT p.Style, g.VScale, g.YDS, g.FrenchGrade
    FROM recent_attempts a
    JOIN PROBLEM p ON p.ProblemID = a.ProblemID
    JOIN GRADE g ON g.GradeID = p.GradeID
    WHERE a.Outcome IN ('flash', 'send')
),
grade_labels AS (
    SELECT 'VScale' AS ScaleName, VScale AS GradeLabel, SUBSTRING(VScale, 2) AS GradeKey
    FROM successful_grades WHERE Style = 'boulder' AND VScale IS NOT NULL
    UNION ALL
    SELECT 'YDS', YDS, SUBSTRING(YDS, 3)
    FROM successful_grades WHERE Style IN ('sport', 'trad') AND YDS IS NOT NULL
    UNION ALL
    SELECT 'French', FrenchGrade, FrenchGrade
    FROM successful_grades WHERE Style IN ('sport', 'trad') AND FrenchGrade IS NOT NULL
),
ranked_grades AS (
    SELECT ScaleName, GradeLabel,
           ROW_NUMBER() OVER (
               PARTITION BY ScaleName
               ORDER BY CAST(NULLIF(REGEXP_SUBSTR(GradeKey, '^[0-9]+'), '') AS UNSIGNED) DESC,
                        GradeKey DESC
           ) AS GradeRank
    FROM grade_labels
)
SELECT (SELECT COUNT(*) FROM recent_sessions) AS Sessions,
       (SELECT COUNT(*) FROM recent_attempts) AS Attempts,
       MAX(CASE WHEN ScaleName = 'VScale' THEN GradeLabel END) AS BestVScale,
       MAX(CASE WHEN ScaleName = 'YDS' THEN GradeLabel END) AS BestYDS,
       MAX(CASE WHEN ScaleName = 'French' THEN GradeLabel END) AS BestFrenchGrade
FROM ranked_grades
WHERE GradeRank = 1;

-- Q2. Latest session in the Home window. No row means no recent sessions.
SELECT s.SessionID, s.SessionDate, l.Name AS Location, s.Feeling,
       COUNT(a.AttemptID) AS Attempts,
       COALESCE(SUM(a.Outcome IN ('flash', 'send')), 0) AS Sends
FROM `SESSION` s
JOIN LOCATION l ON l.LocationID = s.LocationID
LEFT JOIN ATTEMPT a ON a.SessionID = s.SessionID
WHERE s.UserID = @user_id
  AND s.SessionDate BETWEEN @home_start AND @as_of_date
GROUP BY s.SessionID, s.SessionDate, l.Name, s.Feeling
ORDER BY s.SessionDate DESC, s.SessionID DESC
LIMIT 1;

-- Q3. Active-goal count and one preview, ordered by nearest target date.
-- Overdue goals stay active until the climber changes their status.
SELECT COUNT(*) AS ActiveGoals
FROM GOAL
WHERE UserID = @user_id AND Status = 'active';

SELECT g.GoalID, g.TargetStyle, g.TargetDate, g.CreatedAt,
       CASE WHEN g.TargetStyle = 'boulder' THEN gr.VScale
            ELSE COALESCE(gr.YDS, gr.FrenchGrade) END AS Grade
FROM GOAL g
JOIN GRADE gr ON gr.GradeID = g.GradeID
WHERE g.UserID = @user_id AND g.Status = 'active'
ORDER BY g.TargetDate, g.GoalID
LIMIT 1;

-- =============================================================================
-- PROGRESS TRENDS (screen)
-- =============================================================================

SET @progress_start = '2026-10-01';
SET @progress_end = @as_of_date;
SET @progress_style = 'boulder';   -- NULL means all styles
SET @progress_location_id = 1;     -- NULL means all locations
SET @progress_tag_ids = '1,4';      -- comma-separated tag IDs; NULL means all

-- Q4. Location and characteristic filter choices.
SELECT LocationID, Name, City, State FROM LOCATION ORDER BY Name, LocationID;
SELECT TagID, TagName FROM TAG ORDER BY TagName;

-- Q5. One result set for the summary, grade chart, and feeling breakdown.
-- The tag filter matches any selected tag. EXISTS keeps each attempt at one
-- row even when its problem matches several tags. Historical attempts on
-- removed problems still count. SendRate is a fraction; NULL means no tries.
-- Match text filters using the tables' collation, regardless of client settings.
WITH filtered_attempts AS (
    SELECT a.AttemptID, s.SessionDate, s.Feeling, p.Style,
           a.Outcome IN ('flash', 'send') AS IsSend,
           g.VScale, g.YDS, g.FrenchGrade
    FROM `SESSION` s
    JOIN ATTEMPT a ON a.SessionID = s.SessionID
    JOIN PROBLEM p ON p.ProblemID = a.ProblemID
    JOIN GRADE g ON g.GradeID = p.GradeID
    WHERE s.UserID = @user_id
      AND s.SessionDate BETWEEN @progress_start AND @progress_end
      AND (@progress_style IS NULL
           OR p.Style = CONVERT(@progress_style USING utf8mb4) COLLATE utf8mb4_general_ci)
      AND (@progress_location_id IS NULL OR s.LocationID = @progress_location_id)
      AND (@progress_tag_ids IS NULL OR EXISTS (
          SELECT 1
          FROM PROBLEM_TAG pt
          WHERE pt.ProblemID = p.ProblemID
            AND FIND_IN_SET(pt.TagID, @progress_tag_ids) > 0
      ))
),
grade_labels AS (
    SELECT SessionDate, 'VScale' AS ScaleName,
           VScale AS GradeLabel, SUBSTRING(VScale, 2) AS GradeKey
    FROM filtered_attempts WHERE IsSend = 1 AND Style = 'boulder' AND VScale IS NOT NULL
    UNION ALL
    SELECT SessionDate, 'YDS', YDS, SUBSTRING(YDS, 3)
    FROM filtered_attempts WHERE IsSend = 1 AND Style IN ('sport', 'trad') AND YDS IS NOT NULL
    UNION ALL
    SELECT SessionDate, 'French', FrenchGrade, FrenchGrade
    FROM filtered_attempts WHERE IsSend = 1 AND Style IN ('sport', 'trad') AND FrenchGrade IS NOT NULL
),
grade_scopes AS (
    -- A NULL date ranks all successes for the summary. Actual dates
    -- rank just the successes on that day for the chart.
    SELECT CAST(NULL AS DATE) AS ChartDate, ScaleName, GradeLabel, GradeKey FROM grade_labels
    UNION ALL
    SELECT SessionDate, ScaleName, GradeLabel, GradeKey FROM grade_labels
),
ranked_grades AS (
    SELECT ChartDate, ScaleName, GradeLabel,
           ROW_NUMBER() OVER (
               PARTITION BY ChartDate, ScaleName
               ORDER BY CAST(NULLIF(REGEXP_SUBSTR(GradeKey, '^[0-9]+'), '') AS UNSIGNED) DESC,
                        GradeKey DESC
           ) AS GradeRank
    FROM grade_scopes
),
best_grades AS (
    SELECT ChartDate,
           MAX(CASE WHEN ScaleName = 'VScale' THEN GradeLabel END) AS BestVScale,
           MAX(CASE WHEN ScaleName = 'YDS' THEN GradeLabel END) AS BestYDS,
           MAX(CASE WHEN ScaleName = 'French' THEN GradeLabel END) AS BestFrenchGrade
    FROM ranked_grades
    WHERE GradeRank = 1
    GROUP BY ChartDate
),
summary AS (
    SELECT COUNT(*) AS Attempts, AVG(IsSend) AS SendRate
    FROM filtered_attempts
),
feeling_scores AS (
    SELECT 1 AS Feeling UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
),
progress_results AS (
    SELECT 'summary' AS ResultType, CAST(NULL AS DATE) AS SessionDate, NULL AS Feeling,
           s.Attempts, s.SendRate, g.BestVScale, g.BestYDS, g.BestFrenchGrade
    FROM summary s
    LEFT JOIN best_grades g ON g.ChartDate IS NULL
    UNION ALL
    SELECT 'date', ChartDate, NULL, NULL, NULL, BestVScale, BestYDS, BestFrenchGrade
    FROM best_grades
    WHERE ChartDate IS NOT NULL
    UNION ALL
    SELECT 'feeling', NULL, f.Feeling, COUNT(a.AttemptID), AVG(a.IsSend), NULL, NULL, NULL
    FROM feeling_scores f
    LEFT JOIN filtered_attempts a ON a.Feeling = f.Feeling
    GROUP BY f.Feeling
)
SELECT ResultType, SessionDate, Feeling, Attempts, SendRate, BestVScale, BestYDS, BestFrenchGrade
FROM progress_results
ORDER BY FIELD(ResultType, 'summary', 'date', 'feeling'), SessionDate, Feeling;

-- =============================================================================
-- GOALS LIST (screen)
-- =============================================================================

SET @goal_status_filter = NULL;  -- NULL, 'active', 'achieved', 'abandoned'
SET @goal_style_filter = NULL;   -- NULL, 'boulder', 'sport', 'trad'
SET @goal_sort = 'earliest';     -- 'earliest' or 'latest'

-- Q6. Combine the status and style filters for the signed-in user's goals.
SELECT g.GoalID, g.TargetStyle, g.TargetDate, g.Status, g.AchievedDate, g.CreatedAt,
       CASE WHEN g.TargetStyle = 'boulder' THEN gr.VScale
            ELSE COALESCE(gr.YDS, gr.FrenchGrade) END AS Grade
FROM GOAL g
JOIN GRADE gr ON gr.GradeID = g.GradeID
WHERE g.UserID = @user_id
  AND (@goal_status_filter IS NULL
       OR g.Status = CONVERT(@goal_status_filter USING utf8mb4) COLLATE utf8mb4_general_ci)
  AND (@goal_style_filter IS NULL
       OR g.TargetStyle = CONVERT(@goal_style_filter USING utf8mb4) COLLATE utf8mb4_general_ci)
ORDER BY CASE WHEN @goal_sort = 'latest' THEN g.TargetDate END DESC,
         g.TargetDate, g.GoalID;

-- =============================================================================
-- CREATE GOAL (screen)
-- =============================================================================

SET @new_style = 'boulder';
SET @new_grade_id = 5;
SET @new_target_date = DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY);
SET @new_status = 'active';
SET @new_achieved_date = NULL;

-- Q7. Both forms use this picker with their currently selected style.
SELECT GradeID, VScale, YDS, FrenchGrade
FROM GRADE
WHERE (@new_style = 'boulder' AND VScale IS NOT NULL)
   OR (@new_style IN ('sport', 'trad') AND VScale IS NULL)
ORDER BY GradeID;

-- Q8. Create the goal and show the saved values. MySQL assigns GoalID and
-- CreatedAt. The demo rolls back; the app saves the change on submit.
START TRANSACTION;
INSERT INTO GOAL (UserID, GradeID, TargetStyle, TargetDate, Status, AchievedDate)
VALUES (@user_id, @new_grade_id, @new_style, @new_target_date, @new_status,
        CASE WHEN @new_status = 'achieved' THEN @new_achieved_date END);
SET @new_goal_id = LAST_INSERT_ID();
SELECT GoalID, UserID, GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt
FROM GOAL
WHERE GoalID = @new_goal_id AND UserID = @user_id;
ROLLBACK;

-- =============================================================================
-- UPDATE GOAL (screen)
-- =============================================================================

SET @goal_id = 1;
SET @edit_style = 'boulder';
SET @edit_grade_id = 5;
SET @edit_target_date = '2026-12-15';
SET @edit_status = 'active';
SET @edit_achieved_date = NULL;

-- Q9. Prefill the form only when the selected goal belongs to this user.
SELECT GoalID, GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt
FROM GOAL
WHERE GoalID = @goal_id AND UserID = @user_id;

-- Q10. Save changes to the same goal, keeping the original CreatedAt.
-- Active or abandoned clears AchievedDate. The demo rolls back as in Q8.
START TRANSACTION;
UPDATE GOAL
SET GradeID = @edit_grade_id,
    TargetStyle = @edit_style,
    TargetDate = @edit_target_date,
    Status = @edit_status,
    AchievedDate = CASE WHEN @edit_status = 'achieved' THEN @edit_achieved_date END
WHERE GoalID = @goal_id AND UserID = @user_id;
SELECT GoalID, GradeID, TargetStyle, TargetDate, Status, AchievedDate, CreatedAt
FROM GOAL
WHERE GoalID = @goal_id AND UserID = @user_id;
ROLLBACK;
