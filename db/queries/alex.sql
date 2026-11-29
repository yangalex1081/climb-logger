-- =============================================================================
-- Climb Logger  --  db/queries/alex.sql
-- =============================================================================
-- Purpose   : Report and app queries owned by Alex Yang.
-- Owner     : Alex Yang (way9227)
-- Tables    : any table (joins across the whole schema are expected)
-- Run after : a successful ./db/reset.sh (schema + seed + advanced all loaded)
-- Rules     : screens these queries back (M2): Log in, Sign up, Profile, Edit
--             profile,
--             My Gear, Add/Retire gear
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
-- Only Alex Yang edits this file. Pull before you start writing.
-- =============================================================================

-- ---------------------------------------------------------------------------
-- Log in
-- ---------------------------------------------------------------------------

-- 1. Find the account for what the climber typed (username OR email) and
-- fetch its hash. The app checks the typed password against PasswordHash
-- with PHP's password_verify() -- SQL never sees the plain password.
SELECT UserID, Username, FirstName, LastName, PasswordHash
FROM `USER`
WHERE Username = 'yangalex' OR Email = 'yangalex';

-- ---------------------------------------------------------------------------
-- Sign up
-- ---------------------------------------------------------------------------

-- 2. Is the username or email already taken? (rule 2)
-- The screen shows one generic error, so it does not say which one matched.
SELECT COUNT(*) AS TakenCount
FROM `USER`
WHERE Username = 'boulderbex' OR Email = 'bex.harper@gmail.com';

-- 3. Create the account. Phone is optional; weight, height and wingspan are
-- not collected at sign-up, so they start NULL. ID 13 is unused in the seed
-- data; in the app AUTO_INCREMENT assigns it and the UserID column is left
-- out. The hash is password_hash('climb123', PASSWORD_BCRYPT) from PHP.
INSERT INTO `USER`
    (UserID, Username, FirstName, LastName, Email, PasswordHash, DOB, Phone, `Weight`, Height, Wingspan)
VALUES
    (13, 'boulderbex', 'Rebecca', 'Harper', 'bex.harper@gmail.com',
     '$2y$10$sDeJMvTFY3vQSutK38nHKeWeVBCWlRtxB1ZOz/8Br75WnNGlkWyQG',
     '2004-07-21', NULL, NULL, NULL, NULL);

-- ---------------------------------------------------------------------------
-- Profile
-- ---------------------------------------------------------------------------

-- 4. Profile details. Age is derived from DOB, never stored.
SELECT UserID, Username, FirstName, LastName, Email, Phone, DOB,
       TIMESTAMPDIFF(YEAR, DOB, CURDATE()) AS Age,
       `Weight`, Height, Wingspan,
       Wingspan - Height AS ApeIndex
FROM `USER`
WHERE UserID = 1;

-- 5. Profile summary: how much gear the climber owns and has in use.
SELECT u.UserID, u.Username,
       COUNT(ug.UserGearID) AS GearOwned,
       SUM(ug.UserGearID IS NOT NULL AND ug.RetiredDate IS NULL) AS GearInUse
FROM `USER` AS u
LEFT JOIN USER_GEAR AS ug ON u.UserID = ug.UserID
WHERE u.UserID = 1
GROUP BY u.UserID, u.Username;

-- ---------------------------------------------------------------------------
-- Edit profile
-- ---------------------------------------------------------------------------

-- 6. Save edits. Username and DOB are not editable on this screen.
UPDATE `USER`
SET FirstName = 'Becca', Phone = '646-555-0181',
    `Weight` = 58.5, Height = 166, Wingspan = 170
WHERE UserID = 13;

-- 7. Email change: make sure no other user already has the new address.
SELECT COUNT(*) AS TakenCount
FROM `USER`
WHERE Email = 'becca.harper@gmail.com' AND UserID <> 13;

UPDATE `USER` SET Email = 'becca.harper@gmail.com' WHERE UserID = 13;

-- ---------------------------------------------------------------------------
-- My Gear
-- ---------------------------------------------------------------------------

-- 8. All gear the climber owns, in use first, then retired (retired gear stays
-- in the list). Two copies of one product show as two rows (rule 19).
SELECT ug.UserGearID, g.GearType, g.Brand, g.Model, g.Cost,
       ug.PurchaseDate, ug.RetiredDate,
       CASE WHEN ug.RetiredDate IS NULL THEN 'in use' ELSE 'retired' END AS Status,
       DATEDIFF(COALESCE(ug.RetiredDate, CURDATE()), ug.PurchaseDate) AS DaysOwned
FROM USER_GEAR AS ug
JOIN GEAR AS g ON ug.GearID = g.GearID
WHERE ug.UserID = 1
ORDER BY ug.RetiredDate IS NOT NULL, ug.PurchaseDate DESC;

-- 9. Gear filtered by type, only what is still in use.
SELECT ug.UserGearID, g.Brand, g.Model, ug.PurchaseDate
FROM USER_GEAR AS ug
JOIN GEAR AS g ON ug.GearID = g.GearID
WHERE ug.UserID = 1 AND g.GearType = 'shoes' AND ug.RetiredDate IS NULL
ORDER BY ug.PurchaseDate DESC;

-- 10. Catalog value of everything the climber has bought, by gear type.
SELECT g.GearType, COUNT(*) AS Copies, SUM(g.Cost) AS TotalCatalogCost
FROM USER_GEAR AS ug
JOIN GEAR AS g ON ug.GearID = g.GearID
WHERE ug.UserID = 1
GROUP BY g.GearType
ORDER BY TotalCatalogCost DESC;

-- ---------------------------------------------------------------------------
-- Add gear
-- ---------------------------------------------------------------------------

-- 11. Gear type choices for the form.
SELECT DISTINCT GearType FROM GEAR ORDER BY GearType;

-- 12. Is this product already in the catalog?
SELECT GearID FROM GEAR
WHERE GearType = 'shoes' AND Brand = 'Scarpa' AND Model = 'Drago';

-- 13. If not, add the product (ID 16 is unused in the seed data) ...
INSERT INTO GEAR (GearID, GearType, Brand, Model, Cost)
VALUES (16, 'shoes', 'Scarpa', 'Drago', 209.00);

-- ... then record the climber's copy. RetiredDate starts NULL (in use).
INSERT INTO USER_GEAR (UserGearID, UserID, GearID, PurchaseDate, RetiredDate)
VALUES (21, 13, 16, '2026-11-01', NULL);

-- 14. Adding an existing product: a second copy of the same shoe gets its
-- own UserGearID and PurchaseDate (rule 19).
INSERT INTO USER_GEAR (UserGearID, UserID, GearID, PurchaseDate, RetiredDate)
VALUES (22, 13, 16, '2026-11-05', NULL);

-- ---------------------------------------------------------------------------
-- Retire gear
-- ---------------------------------------------------------------------------

-- 15. Retire one copy by setting its date; the row is never deleted.
-- RetiredDate cannot precede PurchaseDate (rule 20, enforced by CHECK).
UPDATE USER_GEAR
SET RetiredDate = '2026-11-07'
WHERE UserGearID = 21 AND RetiredDate IS NULL;

-- 16. The Retire gear screen: one copy, only if it belongs to the logged-in
-- climber (UserID 13 here), so changing the ID in the URL finds nothing.
SELECT ug.UserGearID, ug.PurchaseDate, ug.RetiredDate,
       g.GearType, g.Brand, g.Model
FROM USER_GEAR AS ug
JOIN GEAR AS g ON g.GearID = ug.GearID
WHERE ug.UserGearID = 21 AND ug.UserID = 13;

-- ---------------------------------------------------------------------------
-- Remove gear
-- ---------------------------------------------------------------------------
-- 17. Delete a copy entered by mistake (retiring is for gear really owned).
-- Scoped to the owner. The GEAR catalog row stays for other climbers.
DELETE FROM USER_GEAR
WHERE UserGearID = 22 AND UserID = 13;

-- ---------------------------------------------------------------------------
-- Clean up the demo rows, children before parents, so the sample DB is
-- left exactly as reset.sh built it.
-- ---------------------------------------------------------------------------
DELETE FROM USER_GEAR WHERE UserGearID IN (21, 22);
DELETE FROM GEAR WHERE GearID = 16;
DELETE FROM `USER` WHERE UserID = 13;

-- ---------------------------------------------------------------------------
-- M3 report: table schemas and the number of rows in each table.
-- ---------------------------------------------------------------------------
DESC `USER`;
DESC GEAR;
DESC USER_GEAR;

SELECT COUNT(*) AS UserCount FROM `USER`;
SELECT COUNT(*) AS GearCount FROM GEAR;
SELECT COUNT(*) AS UserGearCount FROM USER_GEAR;
