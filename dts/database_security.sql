-- ═══════════════════════════════════════════════════════════════
--  SECURITY TABLES — Run this AFTER database.sql
--  OM Title Trail System | LGU Siniloan, Laguna
-- ═══════════════════════════════════════════════════════════════

USE om_trail_db;

-- Brute force login tracking
CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  ip_address   VARCHAR(45)  NOT NULL,
  username     VARCHAR(50)  NOT NULL,
  success      TINYINT(1)   NOT NULL DEFAULT 0,
  attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

-- Auto-cleanup old attempts (optional, requires MySQL events enabled)
-- CREATE EVENT IF NOT EXISTS cleanup_login_attempts
--   ON SCHEDULE EVERY 6 HOUR DO
--   DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 24 HOUR);
