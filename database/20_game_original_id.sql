-- ============================================================================
-- MariaDB / MySQL Schema Migration: 20_game_original_id.sql
-- Project: Videogame Vault / Cataloguer
-- Purpose: Adds `original_id` (int(11) NULL) column to `games` table
--          to store the ID of the original game when `is_translation` is checked.
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- 1. Drop legacy `original_name` column if present
-- --------------------------------------------------------
SET @has_original_name = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'games'
      AND COLUMN_NAME = 'original_name'
);

SET @sql_drop_original_name = IF(@has_original_name > 0,
    'ALTER TABLE `games` DROP COLUMN `original_name`',
    'SELECT 1'
);
PREPARE stmt_drop_original_name FROM @sql_drop_original_name;
EXECUTE stmt_drop_original_name;
DEALLOCATE PREPARE stmt_drop_original_name;

-- --------------------------------------------------------
-- 2. Check and add column `original_id` to `games`
-- --------------------------------------------------------
SET @has_original_id = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'games'
      AND COLUMN_NAME = 'original_id'
);

SET @sql_add_original_id = IF(@has_original_id = 0,
    'ALTER TABLE `games` ADD COLUMN `original_id` int(11) DEFAULT NULL AFTER `title`',
    'SELECT 1'
);
PREPARE stmt_add_original_id FROM @sql_add_original_id;
EXECUTE stmt_add_original_id;
DEALLOCATE PREPARE stmt_add_original_id;

-- --------------------------------------------------------
-- 3. Update system_info
-- --------------------------------------------------------
INSERT INTO `system_info` (`item`, `version`, `created`, `updated`)
VALUES ('database', '20.0.0', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE
  `version` = VALUES(`version`),
  `updated` = CURRENT_TIMESTAMP;

INSERT INTO `system_info` (`item`, `version`, `created`, `updated`)
VALUES ('system', '5.3.7', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE
  `version` = VALUES(`version`),
  `updated` = CURRENT_TIMESTAMP;

SET FOREIGN_KEY_CHECKS = 1;
