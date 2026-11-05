-- =============================================================================
-- Climb Logger  --  db/schema/01_users_gear.sql
-- =============================================================================
-- Purpose   : Table definitions for the climber and equipment side of the
--             schema.
-- Owner     : Alex Yang (way9227)
-- Tables    : USER, GEAR, USER_GEAR
-- Run after : nothing -- this is the first file reset.sh imports.
-- Rules     : M1 rules 1-3 (USER), 18-20 (GEAR / USER_GEAR)
-- Notes     : USER_GEAR is the bridge table between USER and GEAR, so both
--             parents
--             must be defined above it inside this same file.
--             Email is required and unique; Username is unique (rules 1-2).
--             Phone, Weight, Height and Wingspan are NULLABLE -- sign-up does
--             not collect the body stats (see docs/ui.md). Units: kg and cm.
--             Age is not stored; it is derived from DOB.
--             USER_GEAR is one owned COPY per row, so (GearID, UserID) must
--             NOT be unique -- a climber can own two of the same shoe (rule
--             19).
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
-- (Intentionally empty -- all SQL in this repo is written by the team.)

CREATE TABLE `USER`(
    UserID INT NOT NULL,
    Username VARCHAR(50) NOT NULL,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL,
    Email VARCHAR(100) NOT NULL,
    DOB DATE NOT NULL,
    Phone VARCHAR(20),
    `Weight` DECIMAL (4, 1),
    Height INT,
    Wingspan INT,
    CONSTRAINT pk_user PRIMARY KEY (UserID),
    CONSTRAINT uq_user_username UNIQUE (Username),
    CONSTRAINT uq_user_email UNIQUE (Email),
    CONSTRAINT chk_user_weight CHECK (`Weight` > 0),
    CONSTRAINT chk_user_height CHECK (Height > 0),
    CONSTRAINT chk_user_wingspan CHECK (Wingspan > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE GEAR(
    GearID INT NOT NULL,
    GearType VARCHAR(30) NOT NULL, -- shoes, harness, chalk bag
    Brand VARCHAR(50) NOT NULL,
    Model VARCHAR(50) NOT NULL,
    Cost DECIMAL(6, 2),
    CONSTRAINT pk_gear PRIMARY KEY (GearID),
    CONSTRAINT chk_gear_cost CHECK (Cost >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE USER_GEAR(
    UserGearID INT NOT NULL,
    UserID INT NOT NULL,
    GearID INT NOT NULL,
    PurchaseDate DATE NOT NULL,
    RetiredDate DATE,
    CONSTRAINT pk_user_gear PRIMARY KEY (UserGearID),
    CONSTRAINT fk_user_gear_user FOREIGN KEY (UserID) REFERENCES `USER`(UserID) ON DELETE CASCADE,
    CONSTRAINT fk_user_gear_gear FOREIGN KEY (GearID) REFERENCES GEAR(GearID),
    CONSTRAINT chk_user_gear_retireddate CHECK (RetiredDate IS NULL OR RetiredDate >= PurchaseDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
