-- Owner: Peijie Ma (pm3688)
-- Each owned table has at least 10 rows. IDs follow the README ranges.
-- GRADE must already contain V0-V6 and YDS 5.7, 5.8, 5.9, 5.10a, 5.10b,
-- 5.11a and 5.12a. Look up GradeID by label so teammate IDs can differ.

-- Real eastern-US gyms; names, addresses and phones checked on 2026-11-06.
-- Sources by LocationID (official websites):
-- 1: https://www.vitalclimbinggym.com/brooklyn
-- 2: https://movementgyms.com/gowanus/
-- 3: https://movementgyms.com/lic/
-- 4: https://movementgyms.com/harlem/
-- 5: https://movementgyms.com/valhalla/
-- 6: https://www.vitalclimbinggym.com/lower-east-side
-- 7: https://www.vitalclimbinggym.com/wh-ues
-- 8: https://movementgyms.com/rockville/
-- 9: https://movementgyms.com/crystal-city/
-- 10: https://movementgyms.com/columbia/
-- VITAL emails: https://www.vitalclimbinggym.com/contact-us
-- Movement's location pages publish contact forms, so unverified email
-- addresses are NULL rather than invented. All ten locations are gyms.
INSERT INTO LOCATION
    (LocationID, Name, LocationType, Street, City, State, Country, Phone, Email)
VALUES
    (1, 'VITAL Brooklyn', 'gym', '221 N 14th Street', 'Brooklyn', 'NY', 'USA', '716-220-8195', 'brooklyncrew@vitalclimbinggym.com'),
    (2, 'Movement Gowanus', 'gym', '242 Butler Street', 'Brooklyn', 'NY', 'USA', '929-567-7625', NULL),
    (3, 'Movement LIC', 'gym', '11-11 44th Drive', 'Queens', 'NY', 'USA', '718-729-7625', NULL),
    (4, 'Movement Harlem', 'gym', '256 W 125th Street', 'New York', 'NY', 'USA', '646-933-7625', NULL),
    (5, 'Movement Valhalla', 'gym', '1 Commerce Street', 'Valhalla', 'NY', 'USA', '914-361-4415', NULL),
    (6, 'VITAL Lower East Side', 'gym', '182 Broome Street', 'New York', 'NY', 'USA', '646-564-3515', 'lowereastsidecrew@vitalclimbinggym.com'),
    (7, 'VITAL West Harlem', 'gym', '3225 Broadway', 'New York', 'NY', 'USA', '212-410-7070 ext 3', 'manhattancrew@vitalclimbinggym.com'),
    (8, 'Movement Rockville', 'gym', '725 Rockville Pike', 'Rockville', 'MD', 'USA', '240-283-9942', NULL),
    (9, 'Movement Crystal City', 'gym', '1235 S Clark Street', 'Arlington', 'VA', 'USA', '703-340-2700', NULL),
    (10, 'Movement Columbia', 'gym', '7125 Columbia Gateway Drive #110', 'Columbia', 'MD', 'USA', '410-872-0060', NULL);

-- Chenyue: each block of four ProblemIDs belongs to one LocationID:
-- 1-4 -> 1, 5-8 -> 2, ..., 37-40 -> 10.
-- Removed problems: 3 (2026-10-31), 8 (2026-11-01), 13 (2026-10-25),
-- 19 (2026-10-28). Sessions attempting them must be on/before that date.
-- All other problems are current.
-- PROBLEM names, grades, colours and dates below are fictional demo data,
-- not a claim about any gym's current inventory. VITAL and Movement Harlem
-- are bouldering-only; rope gyms have boulder/sport examples, never indoor trad.
INSERT INTO PROBLEM
    (ProblemID, LocationID, GradeID, Name, Style, Colour, SetDate, RemovedDate)
VALUES
    (1, 1, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V0'), 'First Steps', 'boulder', 'Yellow', '2026-10-01', NULL),
    (2, 1, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V2'), 'River Balance', 'boulder', 'Blue', '2026-10-05', NULL),
    (3, 1, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V4'), 'Crimp Current', 'boulder', 'Red', '2026-09-15', '2026-10-31'),
    (4, 1, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V6'), 'Pinch Point', 'boulder', 'Black', '2026-10-20', NULL),
    (5, 2, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V1'), 'Jug Ladder', 'boulder', 'Green', '2026-10-03', NULL),
    (6, 2, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V3'), 'Quiet Feet', 'boulder', 'Purple', '2026-10-10', NULL),
    (7, 2, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.10a'), 'Summit Circuit', 'sport', 'Orange', '2026-10-08', NULL),
    (8, 2, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.11a'), 'Roof Garden', 'sport', 'Red', '2026-09-20', '2026-11-01'),
    (9, 3, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V2'), 'Sloper Ferry', 'boulder', 'Blue', '2026-10-06', NULL),
    (10, 3, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V5'), 'East Side Dyno', 'boulder', 'Pink', '2026-10-18', NULL),
    (11, 3, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.9'), 'Long Way Home', 'sport', 'Green', '2026-10-01', NULL),
    (12, 3, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.12a'), 'Bridge Roof', 'sport', 'Black', '2026-10-22', NULL),
    (13, 4, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V0'), 'Easy Metro', 'boulder', 'Yellow', '2026-09-10', '2026-10-25'),
    (14, 4, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V3'), 'Platform Slab', 'boulder', 'Purple', '2026-10-12', NULL),
    (15, 4, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V1'), 'Uptown Express', 'boulder', 'Green', '2026-10-04', NULL),
    (16, 4, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V4'), 'Last Stop', 'boulder', 'Orange', '2026-10-16', NULL),
    (17, 5, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V1'), 'Garden Path', 'boulder', 'Green', '2026-10-02', NULL),
    (18, 5, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V4'), 'Sloper Bloom', 'boulder', 'Red', '2026-10-14', NULL),
    (19, 5, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.10a'), 'State of Flow', 'sport', 'Blue', '2026-09-18', '2026-10-28'),
    (20, 5, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.11a'), 'Canopy Traverse', 'sport', 'Black', '2026-10-21', NULL),
    (21, 6, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V2'), 'North Face Warmup', 'boulder', 'Blue', '2026-10-07', NULL),
    (22, 6, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V3'), 'Loop Theory', 'boulder', 'Purple', '2026-10-11', NULL),
    (23, 6, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V5'), 'Steep Learning', 'boulder', 'Red', '2026-10-19', NULL),
    (24, 6, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V6'), 'Orbit', 'boulder', 'Black', '2026-10-23', NULL),
    (25, 7, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V0'), 'Pine Cone', 'boulder', 'Yellow', '2026-10-02', NULL),
    (26, 7, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V2'), 'Mossy Mantle', 'boulder', 'Blue', '2026-10-08', NULL),
    (27, 7, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V4'), 'Ridge Overhang', 'boulder', 'Red', '2026-10-15', NULL),
    (28, 7, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V6'), 'Needle Jump', 'boulder', 'Black', '2026-10-22', NULL),
    (29, 8, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.7'), 'Hollow Welcome', 'sport', 'Green', '2026-10-03', NULL),
    (30, 8, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.9'), 'Granite Groove', 'sport', 'Blue', '2026-10-09', NULL),
    (31, 8, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.8'), 'Hand Jam Highway', 'sport', 'Orange', '2026-10-14', NULL),
    (32, 8, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.10a'), 'Thin Blue Line', 'sport', 'Purple', '2026-10-21', NULL),
    (33, 9, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.10b'), 'Cedar Skyline', 'sport', 'Blue', '2026-10-04', NULL),
    (34, 9, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.11a'), 'Bluff Roof', 'sport', 'Black', '2026-10-10', NULL),
    (35, 9, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.7'), 'Old Cedar Corner', 'sport', 'Green', '2026-10-16', NULL),
    (36, 9, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.9'), 'Split Trunk', 'sport', 'Orange', '2026-10-23', NULL),
    (37, 10, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V3'), 'River Stone', 'boulder', 'Purple', '2026-10-05', NULL),
    (38, 10, (SELECT MIN(GradeID) FROM GRADE WHERE VScale = 'V5'), 'Skipping Stones', 'boulder', 'Red', '2026-10-11', NULL),
    (39, 10, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.12a'), 'Riverbend Roof', 'sport', 'Black', '2026-10-17', NULL),
    (40, 10, (SELECT MIN(GradeID) FROM GRADE WHERE YDS = '5.10b'), 'Bend in the Crack', 'sport', 'Blue', '2026-10-24', NULL);

INSERT INTO TAG (TagID, TagName) VALUES
    (1, 'crimp'), (2, 'sloper'), (3, 'pinch'), (4, 'overhang'),
    (5, 'slab'), (6, 'jug'), (7, 'balance'), (8, 'beginner'),
    (9, 'endurance'), (10, 'crack'), (11, 'roof'), (12, 'dynamic');

-- Multiple tags per problem exercise M:N joins. Problem 40 deliberately has
-- no tags: a problem may have zero tags and must still appear in the UI.
INSERT INTO PROBLEM_TAG (ProblemID, TagID) VALUES
    (1, 1), (1, 8), (2, 2), (2, 7), (3, 1), (3, 4), (3, 10),
    (4, 3), (4, 5), (5, 6), (5, 8), (6, 1), (6, 2), (6, 7),
    (7, 4), (7, 9), (8, 3), (8, 11), (9, 2), (9, 8),
    (10, 1), (10, 4), (10, 12), (11, 6), (11, 9),
    (12, 3), (12, 4), (12, 11), (13, 5), (13, 8), (14, 2), (14, 7),
    (15, 6), (15, 9), (16, 1), (16, 4), (17, 5), (17, 6),
    (18, 2), (18, 12), (19, 4), (19, 9), (20, 1), (20, 3), (20, 11),
    (21, 1), (21, 8), (22, 2), (22, 7), (23, 4), (23, 5),
    (24, 3), (24, 12), (25, 6), (25, 8), (26, 1), (26, 7),
    (27, 2), (27, 4), (28, 3), (28, 12), (29, 6), (29, 9),
    (30, 1), (30, 4), (31, 9), (31, 10), (32, 1), (32, 9), (32, 10),
    (33, 2), (33, 4), (34, 3), (34, 11), (35, 6), (35, 9),
    (36, 9), (36, 10), (37, 5), (37, 7), (38, 1), (38, 12),
    (39, 3), (39, 4), (39, 11);
