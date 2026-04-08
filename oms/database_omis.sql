-- ═══════════════════════════════════════════════════════════════
--  OMIS — Office of the Mayor Information System
--  database_omis.sql | LGU Siniloan, Laguna
-- ═══════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS omis_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE omis_db;

-- ── USERS ────────────────────────────────────────────────────
-- level 0 = System Admin (full access, manages everything)
-- level 1 = LCE / Mayor
-- level 2 = Admin Officer / Supervisor
-- level 3 = Encoder / Staff
CREATE TABLE IF NOT EXISTS users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(50)  NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  full_name   VARCHAR(100) NOT NULL,
  position    VARCHAR(100) NOT NULL,
  level       TINYINT(1)   NOT NULL DEFAULT 3 COMMENT '0=SysAdmin,1=LCE,2=Admin,3=Encoder',
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  last_login  DATETIME     NULL,
  created_by  INT          NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── MODULES ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS modules (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(50)  NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL,
  icon        VARCHAR(50)  NOT NULL DEFAULT 'folder',
  url         VARCHAR(255) NOT NULL COMMENT 'Path to the module, e.g. /dts/index.php',
  color       VARCHAR(20)  NOT NULL DEFAULT '#166534',
  sort_order  INT          NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── USER MODULE ACCESS ────────────────────────────────────────
-- Controls which users can access which modules
CREATE TABLE IF NOT EXISTS user_module_access (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT         NOT NULL,
  module_id   INT         NOT NULL,
  can_view    TINYINT(1)  NOT NULL DEFAULT 1,
  can_encode  TINYINT(1)  NOT NULL DEFAULT 0,
  can_approve TINYINT(1)  NOT NULL DEFAULT 0,
  granted_by  INT         NOT NULL,
  granted_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_user_module (user_id, module_id),
  FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── LOGIN ATTEMPTS ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  ip_address   VARCHAR(45) NOT NULL,
  username     VARCHAR(50) NOT NULL,
  success      TINYINT(1)  NOT NULL DEFAULT 0,
  attempted_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB;

-- ── AUDIT LOGS ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_logs (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  action       VARCHAR(50) NOT NULL,
  description  TEXT        NOT NULL,
  module_id    INT         NULL,
  performed_by INT         NOT NULL,
  performed_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_performed_at (performed_at)
) ENGINE=InnoDB;

-- ════════════════════════════════════════════════════════════
--  SEED DATA
-- ════════════════════════════════════════════════════════════

-- System Admin (password: password)
INSERT INTO users (username, password, full_name, position, level) VALUES
('sysadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'ICT Officer / System Admin', 0),
('lce',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mayor Juan dela Cruz',  'Local Chief Executive',      1),
('admin',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ma. Patricia Santos',   'Supervising Admin Officer',   2),
('encoder',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rose M. Dela Rosa',     'Administrative Aide',         3);
-- All passwords: password

-- Modules
INSERT INTO modules (name, slug, description, icon, url, color, sort_order) VALUES
('OM Title Trail',    'om-trail',  'Official communication tracking and response trail management', 'mail',    '/dts/index.php',  '#166534', 1),
('Document Tracking', 'dts',       'Incoming and outgoing document monitoring system',              'folder',  '#',               '#1d4ed8', 2),
('Personnel Records', 'hr',        'Employee information and personnel management',                 'users',   '#',               '#7c3aed', 3),
('Project Monitoring','projects',  'Track and monitor LGU projects and programs',                   'chart',   '#',               '#b45309', 4);

-- Grant all active users access to OM Trail module
INSERT INTO user_module_access (user_id, module_id, can_view, can_encode, can_approve, granted_by) VALUES
(2, 1, 1, 1, 1, 1),  -- lce: full access to OM Trail
(3, 1, 1, 1, 1, 1),  -- admin: full access to OM Trail
(4, 1, 1, 1, 0, 1);  -- encoder: view + encode, no approve
