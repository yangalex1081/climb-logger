-- Owner: Peijie Ma (pm3688). Run as a database administrator after reset.sh.
-- This is a template, not a file to import directly. From the repo root run:
--   php db/security/prepare_grants.php
-- Then import db/security/grants.local.sql with the mysql client.
-- The helper replaces the tokens with fresh passwords in a gitignored file.
-- Accounts are local to the host; MySQL is not opened to the Internet.

CREATE USER IF NOT EXISTS 'climb_app'@'localhost' IDENTIFIED BY {{APP_PASSWORD}};
CREATE USER IF NOT EXISTS 'climb_alex'@'localhost' IDENTIFIED BY {{ALEX_PASSWORD}};
CREATE USER IF NOT EXISTS 'climb_chenyue'@'localhost' IDENTIFIED BY {{CHENYUE_PASSWORD}};
CREATE USER IF NOT EXISTS 'climb_peijie'@'localhost' IDENTIFIED BY {{PEIJIE_PASSWORD}};
CREATE USER IF NOT EXISTS 'climb_kushaal'@'localhost' IDENTIFIED BY {{KUSHAAL_PASSWORD}};

-- Reapplying the prepared file uses its same passwords and exact permissions.
ALTER USER 'climb_app'@'localhost' IDENTIFIED BY {{APP_PASSWORD}};
ALTER USER 'climb_alex'@'localhost' IDENTIFIED BY {{ALEX_PASSWORD}};
ALTER USER 'climb_chenyue'@'localhost' IDENTIFIED BY {{CHENYUE_PASSWORD}};
ALTER USER 'climb_peijie'@'localhost' IDENTIFIED BY {{PEIJIE_PASSWORD}};
ALTER USER 'climb_kushaal'@'localhost' IDENTIFIED BY {{KUSHAAL_PASSWORD}};

REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_app'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_alex'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_chenyue'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_peijie'@'localhost';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'climb_kushaal'@'localhost';

-- The web app has CRUD access to the eleven project tables, and no DDL.
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.`USER` TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.LOCATION TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.GRADE TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.PROBLEM TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.TAG TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.PROBLEM_TAG TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.`SESSION` TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.ATTEMPT TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.GEAR TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.USER_GEAR TO 'climb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON climb_logger.GOAL TO 'climb_app'@'localhost';

-- Developers can read shared sample data, but write only their own tables.
GRANT SELECT ON climb_logger.* TO 'climb_alex'@'localhost', 'climb_chenyue'@'localhost', 'climb_peijie'@'localhost', 'climb_kushaal'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.`USER` TO 'climb_alex'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.GEAR TO 'climb_alex'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.USER_GEAR TO 'climb_alex'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.`SESSION` TO 'climb_chenyue'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.ATTEMPT TO 'climb_chenyue'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.LOCATION TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.PROBLEM TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.TAG TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.PROBLEM_TAG TO 'climb_peijie'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.GRADE TO 'climb_kushaal'@'localhost';
GRANT INSERT, UPDATE, DELETE ON climb_logger.GOAL TO 'climb_kushaal'@'localhost';

-- No GRANT OPTION, CREATE, ALTER, DROP, FILE, or global privileges are given.
-- Privilege changes apply immediately; FLUSH PRIVILEGES is not needed.
