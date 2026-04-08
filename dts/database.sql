-- ═══════════════════════════════════════════════════════════════
--  OM TITLE TRAIL SYSTEM — database.sql (v2)
--  LGU Siniloan, Laguna | MPDO
--  Changes v2:
--    + date_sent column added (kung kailan napadala)
--    + date_received is LOCKED after creation (enforced in PHP)
-- ═══════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS om_trail_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE om_trail_db;

-- ── USERS ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  full_name  VARCHAR(100) NOT NULL,
  role       VARCHAR(80)  NOT NULL,
  level      TINYINT(1)   NOT NULL COMMENT '1=LCE, 2=Admin Officer, 3=Encoder',
  is_active  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── COMMUNICATIONS ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS communications (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  date_received  DATE         NOT NULL  COMMENT 'Locked after creation — cannot be edited by anyone',
  date_sent      DATE         NULL      COMMENT 'Date when letter was actually sent/dispatched to target address',
  title          VARCHAR(255) NOT NULL,
  target_address VARCHAR(255) NOT NULL,
  status         ENUM('Pending','Drafted','Approved','Disapproved','Accomplished') NOT NULL DEFAULT 'Pending',
  created_by     INT          NOT NULL,
  updated_by     INT          NOT NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  is_deleted     TINYINT(1)   NOT NULL DEFAULT 0,
  FOREIGN KEY (created_by) REFERENCES users(id),
  FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ══ IF UPGRADING existing database (tables already exist): ════
-- ALTER TABLE communications
--   ADD COLUMN date_sent DATE NULL
--     COMMENT 'Date when letter was sent to target address'
--     AFTER date_received;

-- ── RESPONSES (Trail entries) ────────────────────────────────
CREATE TABLE IF NOT EXISTS responses (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  communication_id INT          NOT NULL,
  seq_no           INT          NOT NULL,
  note             TEXT         NOT NULL,
  status_after     ENUM('Pending','Drafted','Approved','Disapproved','Accomplished') NOT NULL,
  responded_by     INT          NOT NULL,
  responded_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (communication_id) REFERENCES communications(id) ON DELETE CASCADE,
  FOREIGN KEY (responded_by)     REFERENCES users(id)
) ENGINE=InnoDB;

-- ── AUDIT LOGS ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_logs (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  action           VARCHAR(30)  NOT NULL,
  description      TEXT         NOT NULL,
  communication_id INT          NULL,
  performed_by     INT          NOT NULL,
  performed_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (performed_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ════════════════════════════════════════════════════════════
--  SEED DATA
-- ════════════════════════════════════════════════════════════

-- Users (passwords are bcrypt of their username for demo)
-- lce / lce123 | admin / admin123 | encoder / encoder123
INSERT INTO users (username, password, full_name, role, level) VALUES
('lce',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mayor Juan dela Cruz',  'Local Chief Executive',     1),
('admin',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ma. Patricia Santos',   'Supervising Admin Officer',  2),
('encoder', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rose M. Dela Rosa',     'Endorser / Encoder',         3);

-- Note: The hash above is Laravel's default "password". Use the passwords below:
-- lce: password | admin: password | encoder: password
-- OR update the passwords after setup using:
-- UPDATE users SET password = '$2y$10$...' WHERE username = 'lce';

-- Sample communications (date_received, date_sent, title, ...)
-- date_sent = NULL means hindi pa napapadala
INSERT INTO communications (date_received, date_sent, title, target_address, status, created_by, updated_by, created_at) VALUES
('2025-01-10','2025-01-12','Request for Road Concreting – Brgy. Poblacion',            'DPWH – Laguna District Engineering Office',   'Accomplished', 3, 1, '2025-01-10 08:00:00'),
('2025-01-15','2025-01-17','Health Program Coordination – Anti-TB Campaign',           'Department of Health – Regional Office IV-A', 'Approved',     3, 2, '2025-01-15 09:00:00'),
('2025-02-03', NULL,       'Request for Financial Assistance – Calamity Fund',         'DILG – Province of Laguna',                   'Pending',      3, 3, '2025-02-03 10:00:00'),
('2025-02-14','2025-02-15','Endorsement of Personnel for Training – IT Competency',   'Civil Service Commission – Region IV',         'Drafted',      3, 2, '2025-02-14 08:00:00'),
('2025-03-01','2025-03-03','Zoning Clearance Dispute Resolution – Lot 2345',           'HLURB – Regional Office IV',                  'Disapproved',  3, 1, '2025-03-01 09:00:00'),
('2025-03-10','2025-03-11','Request for Ambulance Deployment Support',                 'Philippine Red Cross – Laguna Chapter',       'Accomplished', 3, 2, '2025-03-10 08:00:00'),
('2025-04-05','2025-04-06','Scholarship Program Application – Senior High Students',  'CHED – Region IV-A',                          'Approved',     3, 2, '2025-04-05 09:00:00'),
('2025-05-12', NULL,       'Environmental Clearance for LGU Composting Facility',     'DENR – CALABARZON Regional Office',           'Pending',      3, 3, '2025-05-12 08:00:00'),
('2025-06-20','2025-06-21','Request for Legal Aid – Indigent Residents',              'Public Attorney''s Office – Laguna',          'Approved',     3, 2, '2025-06-20 09:00:00'),
('2025-07-08', NULL,       'Infrastructure Project Endorsement – Multi-Purpose Hall', 'DSWD – Region IV-A',                          'Drafted',      3, 2, '2025-07-08 08:00:00');

-- Sample responses
INSERT INTO responses (communication_id, seq_no, note, status_after, responded_by, responded_at) VALUES
(1, 1, 'Letter drafted and signed by LCE.', 'Drafted', 2, '2025-01-12 10:00:00'),
(1, 2, 'DPWH acknowledged receipt via email.', 'Approved', 2, '2025-01-18 14:00:00'),
(1, 3, 'Inspection team scheduled for Feb 5.', 'Approved', 2, '2025-01-25 09:00:00'),
(1, 4, 'Inspection completed. Request endorsed to regional office. Accomplished.', 'Accomplished', 1, '2025-02-06 11:00:00'),
(2, 1, 'Initial coordination letter submitted to DOH.', 'Drafted', 2, '2025-01-16 08:30:00'),
(2, 2, 'DOH replied with approval of program partnership.', 'Approved', 2, '2025-01-22 13:00:00'),
(4, 1, 'Draft letter prepared. Awaiting LCE signature.', 'Drafted', 2, '2025-02-14 15:00:00'),
(5, 1, 'Letter submitted with supporting documents.', 'Drafted', 2, '2025-03-02 10:00:00'),
(5, 2, 'HLURB denied request citing regulatory conflict with existing zoning ordinance.', 'Disapproved', 1, '2025-03-15 14:00:00'),
(6, 1, 'Letter sent to Red Cross Chapter Head.', 'Drafted', 2, '2025-03-11 09:00:00'),
(6, 2, 'Red Cross confirmed deployment schedule for March 25.', 'Approved', 2, '2025-03-18 13:00:00'),
(6, 3, 'Ambulance deployed during barangay health day. Mission accomplished.', 'Accomplished', 2, '2025-03-25 17:00:00'),
(7, 1, 'Applications compiled and submitted to CHED.', 'Drafted', 2, '2025-04-06 10:00:00'),
(7, 2, 'CHED approved 12 out of 15 applicants for scholarship.', 'Approved', 2, '2025-04-20 11:00:00'),
(9, 1, 'PAO confirmed schedule for free legal assistance in the municipality.', 'Approved', 2, '2025-06-25 10:00:00'),
(10, 1, 'Draft completed, awaiting budget certification from finance office.', 'Drafted', 2, '2025-07-09 09:00:00');

-- Sample audit logs
INSERT INTO audit_logs (action, description, communication_id, performed_by, performed_at) VALUES
('ADD',      'Added: "Request for Road Concreting – Brgy. Poblacion"', 1, 3, '2025-01-10 08:05:00'),
('ADD',      'Added: "Health Program Coordination – Anti-TB Campaign"', 2, 3, '2025-01-15 09:05:00'),
('RESPONSE', 'Added response #1 to: "Request for Road Concreting – Brgy. Poblacion"', 1, 2, '2025-01-12 10:00:00'),
('RESPONSE', 'Added response #4 to: "Request for Road Concreting" → Accomplished', 1, 1, '2025-02-06 11:00:00');
