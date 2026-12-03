-- ============================================================================
-- MariaDB / MySQL Schema Migration: 18_games_indexes.sql
-- Project: Videogame Vault / Cataloguer
-- Purpose: Adds title and composite (console_id, title) indexes on `games`
--          to optimize server-side pagination and sorted console filtering.
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- 1. Check and add index `idx_games_title` on `games`
-- --------------------------------------------------------
SET @has_idx_games_title = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'games'
      AND INDEX_NAME = 'idx_games_title'
);

SET @sql_add_idx_games_title = IF(@has_idx_games_title = 0,
    'ALTER TABLE `games` ADD INDEX `idx_games_title` (`title`(100))',
    'SELECT 1'
);
PREPARE stmt_add_idx_games_title FROM @sql_add_idx_games_title;
EXECUTE stmt_add_idx_games_title;
DEALLOCATE PREPARE stmt_add_idx_games_title;

-- --------------------------------------------------------
-- 2. Check and add index `idx_games_console_title` on `games`
-- --------------------------------------------------------
SET @has_idx_games_console_title = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'games'
      AND INDEX_NAME = 'idx_games_console_title'
);

SET @sql_add_idx_games_console_title = IF(@has_idx_games_console_title = 0,
    'ALTER TABLE `games` ADD INDEX `idx_games_console_title` (`console_id`, `title`(100))',
    'SELECT 1'
);
PREPARE stmt_add_idx_games_console_title FROM @sql_add_idx_games_console_title;
EXECUTE stmt_add_idx_games_console_title;
DEALLOCATE PREPARE stmt_add_idx_games_console_title;

-- --------------------------------------------------------
-- 3. Update system_info
-- --------------------------------------------------------
INSERT INTO `system_info` (`item`, `version`, `created`, `updated`)
VALUES ('database', '18.0.0', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE
  `version` = VALUES(`version`),
  `updated` = CURRENT_TIMESTAMP;

INSERT INTO `system_info` (`item`, `version`, `created`, `updated`)
VALUES ('system', '5.3.2', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE
  `version` = VALUES(`version`),
  `updated` = CURRENT_TIMESTAMP;

SET FOREIGN_KEY_CHECKS = 1;
