-- ============================================================================
-- MariaDB / MySQL Schema Migration: 19_user_analytics.sql
-- Project: Videogame Vault / Cataloguer
-- Purpose: Adds `use_analytics` (boolean) column to `users` table so users
--          can opt out of player_games download/play/progress tracking.
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- 1. Check and add column `use_analytics` to `users`
-- --------------------------------------------------------
SET @has_use_analytics = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'use_analytics'
);

SET @sql_add_use_analytics = IF(@has_use_analytics = 0,
    'ALTER TABLE `users` ADD COLUMN `use_analytics` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_active`',
    'SELECT 1'
);
PREPARE stmt_add_use_analytics FROM @sql_add_use_analytics;
EXECUTE stmt_add_use_analytics;
DEALLOCATE PREPARE stmt_add_use_analytics;

-- --------------------------------------------------------
-- 2. Update system_info
-- --------------------------------------------------------
INSERT INTO `system_info` (`item`, `version`, `created`, `updated`)
VALUES ('database', '19.0.0', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE
  `version` = VALUES(`version`),
  `updated` = CURRENT_TIMESTAMP;

INSERT INTO `system_info` (`item`, `version`, `created`, `updated`)
VALUES ('system', '5.3.3', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE
  `version` = VALUES(`version`),
  `updated` = CURRENT_TIMESTAMP;

SET FOREIGN_KEY_CHECKS = 1;
