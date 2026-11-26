-- Katara Flow database schema for XAMPP MySQL/MariaDB (four actor tables, assignments and sign-in verification).
-- WARNING: this file drops and recreates every table. setup.php only runs it when needed.

CREATE DATABASE IF NOT EXISTS katara_flow_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE katara_flow_app;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_verifications;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS status_logs;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS ncwsc_staff;
DROP TABLE IF EXISTS office_administrator;
DROP TABLE IF EXISTS system_administrator;
DROP TABLE IF EXISTS resident;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE system_administrator (
  admin_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  username VARCHAR(80) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (admin_id),
  UNIQUE KEY uq_admin_username (username),
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB;

CREATE TABLE office_administrator (
  office_admin_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL,            -- the system administrator who created the account
  full_name VARCHAR(150) NOT NULL,
  username VARCHAR(80) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (office_admin_id),
  UNIQUE KEY uq_office_username (username),
  UNIQUE KEY uq_office_email (email),
  KEY idx_office_admin (admin_id),
  CONSTRAINT fk_office_admin
    FOREIGN KEY (admin_id) REFERENCES system_administrator (admin_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ncwsc_staff (
  staff_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL,            -- the system administrator who created the account
  full_name VARCHAR(150) NOT NULL,
  username VARCHAR(80) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  staff_role VARCHAR(50) NOT NULL DEFAULT 'Field Officer',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (staff_id),
  UNIQUE KEY uq_staff_username (username),
  UNIQUE KEY uq_staff_email (email),
  KEY idx_staff_admin (admin_id),
  CONSTRAINT fk_staff_admin
    FOREIGN KEY (admin_id) REFERENCES system_administrator (admin_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE resident (
  resident_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  username VARCHAR(80) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (resident_id),
  UNIQUE KEY uq_resident_username (username),
  UNIQUE KEY uq_resident_email (email)
) ENGINE=InnoDB;

CREATE TABLE locations (
  location_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  area_name VARCHAR(120) NOT NULL,
  PRIMARY KEY (location_id),
  UNIQUE KEY uq_locations_area_name (area_name)
) ENGINE=InnoDB;

CREATE TABLE reports (
  report_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_number VARCHAR(40) NOT NULL,
  resident_id INT UNSIGNED NOT NULL,
  location_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NULL,                -- the NCWSC officer the office administrator assigned (NULL = not assigned yet)
  landmark VARCHAR(255) NOT NULL DEFAULT '',
  problem_type VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Reported',
  date_reported DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_resolved DATETIME NULL,
  PRIMARY KEY (report_id),
  UNIQUE KEY uq_reports_report_number (report_number),
  KEY idx_reports_resident_date (resident_id, date_reported),
  KEY idx_reports_staff (staff_id),
  KEY idx_reports_location (location_id),
  KEY idx_reports_status (status),
  CONSTRAINT chk_reports_status CHECK (status IN ('Reported', 'In Progress', 'Resolved')),
  CONSTRAINT fk_reports_resident
    FOREIGN KEY (resident_id) REFERENCES resident (resident_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_reports_location
    FOREIGN KEY (location_id) REFERENCES locations (location_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_reports_staff
    FOREIGN KEY (staff_id) REFERENCES ncwsc_staff (staff_id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Every assignment (and reassignment) of a report to an NCWSC officer is kept as history.
CREATE TABLE assignments (
  assignment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NOT NULL,
  office_admin_id INT UNSIGNED NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (assignment_id),
  KEY idx_assignments_report (report_id),
  KEY idx_assignments_staff (staff_id),
  KEY idx_assignments_office (office_admin_id),
  CONSTRAINT fk_assignments_report
    FOREIGN KEY (report_id) REFERENCES reports (report_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_assignments_staff
    FOREIGN KEY (staff_id) REFERENCES ncwsc_staff (staff_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_assignments_office
    FOREIGN KEY (office_admin_id) REFERENCES office_administrator (office_admin_id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE status_logs (
  log_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  report_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NULL,                -- NULL = the first entry, made when the resident submitted
  old_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NOT NULL,
  notes TEXT NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (log_id),
  KEY idx_status_logs_report_date (report_id, changed_at),
  KEY idx_status_logs_staff (staff_id),
  CONSTRAINT fk_status_logs_report
    FOREIGN KEY (report_id) REFERENCES reports (report_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_status_logs_staff
    FOREIGN KEY (staff_id) REFERENCES ncwsc_staff (staff_id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  recipient_id INT UNSIGNED NOT NULL,        -- the resident who receives it
  report_id INT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id),
  KEY idx_notifications_recipient_date (recipient_id, created_at),
  KEY idx_notifications_report (report_id),
  CONSTRAINT fk_notifications_recipient
    FOREIGN KEY (recipient_id) REFERENCES resident (resident_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_notifications_report
    FOREIGN KEY (report_id) REFERENCES reports (report_id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB;

-- One row per sign-in verification code. Only a hash of the code is stored.
CREATE TABLE login_verifications (
  verification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_role VARCHAR(20) NOT NULL,         -- resident, staff, office or admin
  account_id INT UNSIGNED NOT NULL,          -- the id inside that role's table
  channel VARCHAR(10) NOT NULL,              -- email or phone
  destination VARCHAR(254) NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  used TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (verification_id),
  KEY idx_login_verifications_account (account_role, account_id, used)
) ENGINE=InnoDB;

INSERT INTO locations (area_name) VALUES
  ('Kibera'),
  ('Mathare'),
  ('Embakasi'),
  ('Kasarani'),
  ('Westlands'),
  ('Kawangware'),
  ('Dandora'),
  ('Eastleigh'),
  ('Langata'),
  ('Roysambu');
