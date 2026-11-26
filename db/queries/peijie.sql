-- Owner: Peijie Ma (pm3688)
-- Run after ./db/reset.sh. The numbers and text below are example inputs.

-- 1. Locations list.
SELECT LocationID, Name, LocationType, City
FROM LOCATION
ORDER BY Name;

-- 2. Search by location name and type.
SELECT LocationID, Name, LocationType, City
FROM LOCATION
WHERE Name LIKE '%VITAL%' AND LocationType = 'gym'
ORDER BY Name;

-- 3. Location Detail: address and contact information.
SELECT * FROM LOCATION WHERE LocationID = 1;

-- 4. Current problems at the selected location.
-- Show VScale for boulders and YDS or FrenchGrade for routes in the UI.
SELECT p.ProblemID, p.Name, p.Style, p.Colour,
       g.VScale, g.YDS, g.FrenchGrade, p.SetDate, p.RemovedDate
FROM PROBLEM AS p
JOIN GRADE AS g ON p.GradeID = g.GradeID
WHERE p.LocationID = 1 AND p.RemovedDate IS NULL
ORDER BY p.Name;

-- 5. "All" also includes removed problems.
SELECT p.ProblemID, p.Name, p.Style, p.Colour,
       g.VScale, g.YDS, g.FrenchGrade, p.SetDate, p.RemovedDate
FROM PROBLEM AS p
JOIN GRADE AS g ON p.GradeID = g.GradeID
WHERE p.LocationID = 1
ORDER BY p.Name;

-- 6. Filter current problems by location, style, grade and tag.
-- DISTINCT keeps a problem from appearing more than once.
SELECT DISTINCT p.ProblemID, p.Name, p.Style, g.VScale, g.YDS, g.FrenchGrade
FROM PROBLEM AS p
JOIN GRADE AS g ON p.GradeID = g.GradeID
JOIN PROBLEM_TAG AS pt ON p.ProblemID = pt.ProblemID
WHERE p.LocationID = 1
  AND p.Style = 'boulder'
  AND p.GradeID = (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V2')
  AND pt.TagID = 2
  AND p.RemovedDate IS NULL
ORDER BY p.Name;

-- 7. Problem Detail, including a removed or untagged problem.
SELECT p.ProblemID, p.Name, l.Name AS LocationName, p.LocationID,
       p.Style, p.GradeID, p.Colour, p.SetDate, p.RemovedDate,
       g.VScale, g.YDS, g.FrenchGrade
FROM PROBLEM AS p
JOIN LOCATION AS l ON p.LocationID = l.LocationID
JOIN GRADE AS g ON p.GradeID = g.GradeID
WHERE p.ProblemID = 1;

-- 8. Tags for Problem Detail and the Edit Problem form.
SELECT t.TagID, t.TagName
FROM TAG AS t
JOIN PROBLEM_TAG AS pt ON t.TagID = pt.TagID
WHERE pt.ProblemID = 1
ORDER BY t.TagName;

-- 9. The signed-in climber's attempts on this problem.
SELECT s.SessionID, s.SessionDate, a.AttemptID,
       a.AttemptNumber, a.Outcome, a.AttemptNotes
FROM ATTEMPT AS a
JOIN `SESSION` AS s ON a.SessionID = s.SessionID
WHERE a.ProblemID = 1 AND s.UserID = 1
ORDER BY s.SessionDate DESC, s.SessionID DESC, a.AttemptNumber;

-- 10. Grade choices for a boulder.
SELECT * FROM GRADE
WHERE VScale IS NOT NULL AND YDS IS NULL AND FrenchGrade IS NULL
ORDER BY GradeID;

-- 11. Grade choices for a sport or trad route.
SELECT * FROM GRADE
WHERE VScale IS NULL AND (YDS IS NOT NULL OR FrenchGrade IS NOT NULL)
ORDER BY GradeID;

-- 12. Available tags for the form.
SELECT * FROM TAG ORDER BY TagName;

-- 13. Add, edit and delete examples. Run on the fresh sample database.
-- IDs 11 and 41 are unused in the seed data. The examples remove their own
-- rows at the end. In the app, AUTO_INCREMENT assigns IDs for new records.
INSERT INTO LOCATION
    (LocationID, Name, LocationType, Street, City, State, Country, Phone, Email)
VALUES
    (11, 'VITAL Upper East Side', 'gym', '1506 Lexington Avenue', 'New York',
     'NY', 'USA', '212-410-7070 ext 2', 'manhattancrew@vitalclimbinggym.com');

INSERT INTO PROBLEM
    (ProblemID, LocationID, GradeID, Name, Style, Colour, SetDate, RemovedDate)
VALUES
    (41, 11, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V3'),
     'Practice Slab', 'boulder', 'Blue', '2026-11-01', NULL);

INSERT INTO PROBLEM_TAG (ProblemID, TagID) VALUES (41, 2), (41, 7);

UPDATE PROBLEM
SET Name = 'Practice Slab Revised', Colour = 'Purple'
WHERE ProblemID = 41;

-- Remove a problem by updating its date, so historical attempts remain.
UPDATE PROBLEM SET RemovedDate = '2026-11-06' WHERE ProblemID = 41;

-- Remove one tag from a problem.
DELETE FROM PROBLEM_TAG WHERE ProblemID = 41 AND TagID = 2;

-- Delete the remaining demo records, children before parents.
-- Only delete an unused problem; one with attempts must be kept.
DELETE FROM PROBLEM_TAG WHERE ProblemID = 41;
DELETE FROM PROBLEM WHERE ProblemID = 41;
DELETE FROM LOCATION WHERE LocationID = 11;

-- 14. M3 report: table schemas and the number of rows in each table.
DESC LOCATION;
DESC PROBLEM;
DESC TAG;
DESC PROBLEM_TAG;

SELECT COUNT(*) AS LocationCount FROM LOCATION;
SELECT COUNT(*) AS ProblemCount FROM PROBLEM;
SELECT COUNT(*) AS TagCount FROM TAG;
SELECT COUNT(*) AS ProblemTagCount FROM PROBLEM_TAG;

-- 15. Milestone 4 combined filters, matching locations/index.php and detail.php.
-- These variables are example inputs. PHP uses positional ? parameters instead.
SET @name_search = '%VITAL%';
SET @location_type = 'gym';
SELECT LocationID, Name, LocationType, City FROM LOCATION
WHERE Name LIKE @name_search
  AND (@location_type = '' OR LocationType = @location_type)
ORDER BY Name;

SET @location_id = 1;
SET @problem_search = '%';
SET @style = '';
SET @grade_id = '';
SET @tag_id = '';
SET @availability = 'current';
SELECT p.*, g.VScale, g.YDS, g.FrenchGrade
FROM PROBLEM p JOIN GRADE g ON p.GradeID = g.GradeID
WHERE p.LocationID = @location_id AND p.Name LIKE @problem_search
  AND (@style = '' OR p.Style = @style)
  AND (@grade_id = '' OR p.GradeID = @grade_id)
  AND (@availability = 'all' OR p.RemovedDate IS NULL)
  AND (@tag_id = '' OR EXISTS (
      SELECT 1 FROM PROBLEM_TAG pt
      WHERE pt.ProblemID = p.ProblemID AND pt.TagID = @tag_id))
ORDER BY p.Name;

-- Form choices: locations, grades and tags.
SELECT LocationID, Name FROM LOCATION ORDER BY Name;
SELECT * FROM GRADE ORDER BY GradeID;
SELECT * FROM TAG ORDER BY TagName;

-- 16. Updating problem details must preserve existing attempt history.
-- The form runs these reads and the UPDATE/tag replacement in one transaction.
SET @problem_id = 1;
SET @proposed_removed_date = '2026-01-01';
START TRANSACTION;
SELECT LocationID FROM PROBLEM WHERE ProblemID = @problem_id FOR UPDATE;
SELECT COUNT(*) FROM ATTEMPT WHERE ProblemID = @problem_id;
SELECT COUNT(*) FROM ATTEMPT a JOIN `SESSION` s ON a.SessionID = s.SessionID
WHERE a.ProblemID = @problem_id AND s.SessionDate > @proposed_removed_date;
SELECT * FROM GRADE
WHERE GradeID = (SELECT GradeID FROM PROBLEM WHERE ProblemID = @problem_id)
LOCK IN SHARE MODE;
ROLLBACK;

-- 17. Complete CRUD examples for LOCATION and TAG, rolled back after the demo.
START TRANSACTION;
INSERT INTO LOCATION (Name, LocationType, Street, City, State, Country, Phone, Email)
VALUES ('M4 practice location', 'gym', NULL, 'New York', 'NY', 'USA', NULL, NULL);
SET @new_location = LAST_INSERT_ID();
UPDATE LOCATION SET Name = 'M4 revised location', LocationType = 'gym',
    Street = NULL, City = 'New York', State = 'NY', Country = 'USA',
    Phone = NULL, Email = NULL
WHERE LocationID = @new_location;
DELETE FROM LOCATION WHERE LocationID = @new_location;
INSERT INTO TAG (TagName) VALUES ('m4-practice-tag');
SET @new_tag = LAST_INSERT_ID();
UPDATE TAG SET TagName = 'm4-revised-tag' WHERE TagID = @new_tag;
DELETE FROM TAG WHERE TagID = @new_tag;
ROLLBACK;

-- 18. A problem and its tags are saved/deleted together, not in separate commits.
START TRANSACTION;
INSERT INTO PROBLEM (LocationID, GradeID, Name, Style, Colour, SetDate, RemovedDate)
VALUES (1, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V2'),
        'M4 practice problem', 'boulder', 'Blue', NULL, NULL);
SET @new_problem = LAST_INSERT_ID();
INSERT INTO PROBLEM_TAG (ProblemID, TagID) VALUES (@new_problem, 2);
UPDATE PROBLEM SET LocationID = 1,
    GradeID = (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V3'),
    Name = 'M4 revised problem', Style = 'boulder', Colour = 'Green',
    SetDate = NULL, RemovedDate = NULL
WHERE ProblemID = @new_problem;
SELECT TagID FROM PROBLEM_TAG WHERE ProblemID = @new_problem;
SELECT ProblemID FROM PROBLEM WHERE ProblemID = @new_problem FOR UPDATE;
DELETE FROM PROBLEM_TAG WHERE ProblemID = @new_problem;
DELETE FROM PROBLEM WHERE ProblemID = @new_problem;
ROLLBACK;
