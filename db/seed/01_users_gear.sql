-- =============================================================================
-- Climb Logger  --  db/seed/01_users_gear.sql
-- =============================================================================
-- Purpose   : Seed rows for the climber and equipment tables.
-- Owner     : Alex Yang (way9227)
-- Tables    : USER, GEAR, USER_GEAR
-- Run after : all of db/schema/01 through db/schema/04
-- Rules     : M1 rules 1-3 (USER), 18-20 (GEAR / USER_GEAR)
-- Notes     : Reserved IDs (README): UserID 1-12, GearID 1-15, UserGearID 1-20.
--             At least 10 realistic rows per table.
--             Every USER needs an Email; Phone may be NULL (rule 1).
--             Usernames and Emails must not repeat (rule 2).
--             Weight in kg, Height and Wingspan in cm, all positive; leaving
--             some NULL is realistic, since sign-up does not ask for them.
--             GearType examples: shoes, harness, chalk bag. Cost is the
--             catalog price in dollars, >= 0.
--             RetiredDate >= PurchaseDate, or NULL if still in use (rule 20).
--             Give at least one climber two copies of the same GEAR row --
--             it demonstrates rule 19 and the USER_GEAR design.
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

-- Write your SQL for this file below this line.
-- Parents first: USER and GEAR, then the USER_GEAR bridge rows.

-- USER: IDs 1-12. Some body stats and phones are NULL on purpose (sign-up
-- does not collect them). Users 11 and 12 own no gear (rule 3: zero is fine).
-- PasswordHash: every seed user's password is the demo password 'climb123'.
-- Each hash is different because bcrypt salts every one; generated with
-- PHP's password_hash('climb123', PASSWORD_BCRYPT).
INSERT INTO `USER`
    (UserID, Username, FirstName, LastName, Email, PasswordHash, DOB, Phone, `Weight`, Height, Wingspan)
VALUES
    (1,  'yangalex',     'Alex',    'Yang',      'yangalex1081@gmail.com', '$2y$10$sDeJMvTFY3vQSutK38nHKeWeVBCWlRtxB1ZOz/8Br75WnNGlkWyQG',   '2003-12-04', '917-232-5688', 80.5, 183, 180),
    (2,  'crimpqueen',   'Maya',    'Thompson',  'maya.thompson@gmail.com', '$2y$10$oHSHF3fRma.2MlKbml3.NeugRfnGJPXv1beKWwxUIGom07MkAzpwC',  '2001-06-17', '646-555-0142', 57.2, 165, 168),
    (3,  'dynojoe',      'Joseph',  'Ramirez',   'jramirez@outlook.com', '$2y$10$331N4fKzLr5rpdFtVr4clehJfbZtOPmKnH5NAix1g.spDwTalGcNa',     '1998-02-09', NULL,           74.0, 178, 185),
    (4,  'slabsarah',    'Sarah',   'Kim',       'sarah.kim@nyu.edu', '$2y$10$Y5T3fz0fb3BDbLZavOqvsu0Pihjldkw7uiIlRVSbnufYYupc08PVi',        '2004-09-23', '347-555-0198', 52.8, 160, 161),
    (5,  'beta_ben',     'Benjamin','Okafor',    'ben.okafor@gmail.com', '$2y$10$76NcC3huy8vPY7zMNi.1HeGkjYEBkFJ8VhYJxITFQ58ip.SnWLQ.6',     '1995-11-30', '718-555-0117', 82.3, 188, 194),
    (6,  'pinchpriya',   'Priya',   'Natarajan', 'priya.n@yahoo.com', '$2y$10$M9OVM4MeUl9dD./GO5XCrOpvunW13ONW6zrA5kzq0SHokeSOafYzi',        '2002-03-14', NULL,           NULL, 162, NULL),
    (7,  'heelhookhank', 'Henry',   'Walsh',     'hwalsh@protonmail.com', '$2y$10$lF8dU4CBqA6kzoPRLp5OBOS9gcgYV0ZeZiYKH.BjJugsf5eCMbejK',    '1989-07-05', '212-555-0163', 70.6, 175, 176),
    (8,  'lena_sends',   'Lena',    'Fischer',   'lena.fischer@gmail.com', '$2y$10$WW0dytEkfzueS/pigYB4BO1/.9Yi5P/.3t/iY7YPaictxw0LwDjea',   '2000-12-28', '929-555-0175', 60.1, 170, 172),
    (9,  'deadpointdan', 'Daniel',  'Chen',      'dchen@nyu.edu', '$2y$10$4jSi2Xudeqa8xqoaGONj.uH6pr8PSCh4nRL.J1eCrEVTx0B8mk9nO',            '2005-04-11', NULL,           NULL, NULL, NULL),
    (10, 'jugjess',      'Jessica', 'Moreno',    'jess.moreno@icloud.com', '$2y$10$9nBYd7wJQM6n9PXHUFXAUez5PpD3H3bZwBXGTiSyJEJLFtlkM9x5y',   '1997-08-19', '646-555-0124', 63.4, 168, 167),
    (11, 'gastongabe',   'Gabriel', 'Lee',       'gabe.lee@gmail.com', '$2y$10$UI3CGEDLuVcWTI/zdlNoOu5m3bYNJbsXM8eI3gYb4BpOBofoojMEi',       '2003-01-26', '917-555-0139', 68.9, 174, 179),
    (12, 'newbie_nora',  'Nora',    'Patel',     'nora.patel@nyu.edu', '$2y$10$kGq3LQQuO4/T6hFnCVpfgezkKBFbYi2bZOrryrJGjyx1JnoZh6o1u',       '2006-05-02', NULL,           NULL, NULL, NULL);

-- GEAR: IDs 1-12. Cost is the catalog price in USD, not what a user paid.
INSERT INTO GEAR
    (GearID, GearType, Brand, Model, Cost)
VALUES
    (1,  'shoes',     'La Sportiva',     'Solution',          199.00),
    (2,  'shoes',     'Scarpa',          'Instinct VS',       199.00),
    (3,  'shoes',     'Evolv',           'Shaman',            185.00),
    (4,  'shoes',     'La Sportiva',     'Tarantulace',        99.00),
    (5,  'shoes',     'Five Ten',        'Hiangle',           180.00),
    (6,  'harness',   'Black Diamond',   'Momentum',           65.00),
    (7,  'harness',   'Petzl',           'Sama',               80.00),
    (8,  'chalk bag', 'Black Diamond',   'Mojo',               22.00),
    (9,  'chalk bag', 'Organic Climbing','Lunch Bag',          45.00),
    (10, 'belay device','Petzl',         'GriGri',            110.00),
    (11, 'rope',      'Sterling',        'Evolution Velocity 9.8', 230.00),
    (12, 'crash pad', 'Black Diamond',   'Mondo',             399.00);

-- USER_GEAR: one row per owned COPY. RetiredDate NULL = still in use.
-- Rule 19: user 1 owns two copies of GearID 1 (first pair retired, resoled
-- out), and user 5 owns two copies of GearID 2.
INSERT INTO USER_GEAR
    (UserGearID, UserID, GearID, PurchaseDate, RetiredDate)
VALUES
    (1,  1,  1,  '2024-03-10', '2025-08-22'),
    (2,  1,  1,  '2025-08-25', NULL),
    (3,  1,  8,  '2024-03-10', NULL),
    (4,  1,  12, '2025-05-01', NULL),
    (5,  2,  3,  '2025-01-15', NULL),
    (6,  2,  6,  '2025-01-15', NULL),
    (7,  2,  10, '2025-02-03', NULL),
    (8,  3,  5,  '2023-09-12', '2025-04-30'),
    (9,  3,  2,  '2025-05-02', NULL),
    (10, 4,  4,  '2026-02-20', NULL),
    (11, 4,  9,  '2026-02-20', NULL),
    (12, 5,  2,  '2024-06-01', '2025-12-15'),
    (13, 5,  2,  '2025-12-18', NULL),
    (14, 5,  7,  '2024-06-01', NULL),
    (15, 5,  11, '2024-07-14', NULL),
    (16, 6,  4,  '2026-09-05', NULL),
    (17, 7,  1,  '2022-10-30', '2024-01-11'),
    (18, 7,  6,  '2021-04-18', '2026-04-18'),
    (19, 8,  3,  '2025-10-07', NULL),
    (20, 10, 8,  '2026-06-12', NULL);
