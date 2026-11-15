-- Run once after backing up your database. MySQL/MariaDB.
ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1;
-- Keep existing placeholder users until the setup command reassigns their audit/import records.
