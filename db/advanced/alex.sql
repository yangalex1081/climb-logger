-- =============================================================================
-- Climb Logger  --  db/advanced/alex.sql
-- =============================================================================
-- Purpose   : Advanced feature owned by Alex Yang -- a trigger, function,
--             stored procedure or CHECK constraint.
-- Owner     : Alex Yang (way9227)
-- Tables    : primarily USER, GEAR, USER_GEAR; may touch others if the rule
--             spans tables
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
-- Only Alex Yang edits this file. Pull before you start writing.
-- =============================================================================

-- Write your SQL for this file below this line.
--
-- Feature type: TRIGGER (the team's CHECKs cover the other type).
-- Enforces the Milestone 2 account rules (docs/ui.md):
--   * USER.DOB cannot be in the future.
--   * USER_GEAR.PurchaseDate cannot be in the future.
-- Why a trigger and not a CHECK: MariaDB rejects CURDATE() inside a CHECK
-- constraint (it is non-deterministic), so "not after today" has to be
-- checked when the row is written. BEFORE INSERT and BEFORE UPDATE both
-- fire, so an edit cannot sneak a future date in either.
-- Seed rows are all dated on or before 2026-11-08; triggers do not re-check
-- rows inserted before they were created anyway.

DELIMITER //

CREATE TRIGGER trg_user_dob_ins
BEFORE INSERT ON `USER`
FOR EACH ROW
BEGIN
    IF NEW.DOB > CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'USER.DOB cannot be in the future';
    END IF;
END//

CREATE TRIGGER trg_user_dob_upd
BEFORE UPDATE ON `USER`
FOR EACH ROW
BEGIN
    IF NEW.DOB > CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'USER.DOB cannot be in the future';
    END IF;
END//

CREATE TRIGGER trg_user_gear_purchase_ins
BEFORE INSERT ON USER_GEAR
FOR EACH ROW
BEGIN
    IF NEW.PurchaseDate > CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'USER_GEAR.PurchaseDate cannot be in the future';
    END IF;
END//

CREATE TRIGGER trg_user_gear_purchase_upd
BEFORE UPDATE ON USER_GEAR
FOR EACH ROW
BEGIN
    IF NEW.PurchaseDate > CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'USER_GEAR.PurchaseDate cannot be in the future';
    END IF;
END//

DELIMITER ;

-- -----------------------------------------------------------------------------
-- Tests for the report screenshots. Run these BY HAND in phpMyAdmin -- they
-- are commented out because the rejected ones raise errors, which would stop
-- reset.sh. Expected results are noted on each line.
-- -----------------------------------------------------------------------------
-- SHOW TRIGGERS;                                               -- lists all 4
--
-- -- Rejected: DOB in the future -> ERROR 1644 'USER.DOB cannot be in the future'
-- INSERT INTO `USER` (UserID, Username, FirstName, LastName, Email, PasswordHash, DOB)
-- VALUES (13, 'timetraveller', 'Tim', 'Future', 'tim@future.com', 'x', '2099-01-01');
--
-- -- Rejected: editing an existing DOB into the future -> ERROR 1644
-- UPDATE `USER` SET DOB = '2099-01-01' WHERE UserID = 1;
--
-- -- Rejected: gear bought in the future -> ERROR 1644
-- INSERT INTO USER_GEAR (UserGearID, UserID, GearID, PurchaseDate)
-- VALUES (21, 1, 1, '2099-01-01');
--
-- -- Accepted: a valid past date goes through, then clean it up
-- INSERT INTO USER_GEAR (UserGearID, UserID, GearID, PurchaseDate)
-- VALUES (21, 1, 1, '2026-11-01');
-- DELETE FROM USER_GEAR WHERE UserGearID = 21;
