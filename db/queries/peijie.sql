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
