-- UFMS - University Facilitation Management System
-- MySQL 8+ / InnoDB / utf8mb4
-- Run order: 001_schema_core.sql, 002_seed.sql (003 onwards is added by the team)

CREATE DATABASE IF NOT EXISTS ufms
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ufms;

SET FOREIGN_KEY_CHECKS = 0;


-- ---------------------------------------------------------------
-- 1. ACCESS: roles, users, students, departments
-- ---------------------------------------------------------------
CREATE TABLE roles (
  role_id      TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  role_name    VARCHAR(40) NOT NULL UNIQUE      -- student, office_operator, office_incharge, chairperson, registrar, super_admin, management
) ENGINE=InnoDB;

CREATE TABLE users (
  user_id        INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  role_id        TINYINT UNSIGNED NOT NULL,
  name           VARCHAR(120) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  phone          VARCHAR(30) NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB;

CREATE TABLE departments (
  department_id    INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  department_name  VARCHAR(120) NOT NULL UNIQUE,
  chairperson_id   INT UNSIGNED NULL,
  CONSTRAINT fk_departments_chair FOREIGN KEY (chairperson_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE students (
  student_id       INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL UNIQUE,
  registration_no  VARCHAR(40) NOT NULL UNIQUE,
  program          VARCHAR(120) NOT NULL,
  department_id    INT UNSIGNED NOT NULL,
  CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(user_id),
  CONSTRAINT fk_students_dept FOREIGN KEY (department_id) REFERENCES departments(department_id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------
-- 2. OFFICES, CATEGORIES, SLA, HOLIDAYS
-- ---------------------------------------------------------------

CREATE TABLE offices (
  office_id       INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  office_name     VARCHAR(120) NOT NULL UNIQUE,
  office_head_id  INT UNSIGNED NULL,
  email           VARCHAR(150) NULL,
  is_default      TINYINT(1) NOT NULL DEFAULT 0,   -- 1 = fallback office (Student Affairs)
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_offices_head FOREIGN KEY (office_head_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE office_staff (
  office_id   INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  staff_role  ENUM('operator','incharge') NOT NULL DEFAULT 'operator',
  PRIMARY KEY (office_id, user_id),
  CONSTRAINT fk_ostaff_office FOREIGN KEY (office_id) REFERENCES offices(office_id),
  CONSTRAINT fk_ostaff_user   FOREIGN KEY (user_id)   REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE sla_rules (
  priority                 ENUM('critical','high','normal','low') PRIMARY KEY,
  resolution_value         INT UNSIGNED NOT NULL,
  resolution_unit          ENUM('hours','working_days') NOT NULL,
  first_reminder_pct       TINYINT UNSIGNED NOT NULL DEFAULT 50,
  second_reminder_pct      TINYINT UNSIGNED NOT NULL DEFAULT 80,
  next_level_after_hours   INT UNSIGNED NOT NULL DEFAULT 24
) ENGINE=InnoDB;

CREATE TABLE query_categories (
  category_id       INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  category_name     VARCHAR(120) NOT NULL UNIQUE,
  office_id         INT UNSIGNED NOT NULL,
  default_priority  ENUM('critical','high','normal','low') NOT NULL DEFAULT 'normal',
  is_active         TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_cat_office FOREIGN KEY (office_id) REFERENCES offices(office_id),
  CONSTRAINT fk_cat_sla    FOREIGN KEY (default_priority) REFERENCES sla_rules(priority)
) ENGINE=InnoDB;

CREATE TABLE holidays (
  holiday_date  DATE PRIMARY KEY,
  description   VARCHAR(150) NOT NULL
) ENGINE=InnoDB;


-- ---------------------------------------------------------------
-- 3. TICKETS and everything that hangs off a ticket
-- ---------------------------------------------------------------

CREATE TABLE tickets (
  ticket_id           INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  reference_no        VARCHAR(20) NOT NULL UNIQUE,            -- UFMS-2026-000001
  student_id          INT UNSIGNED NOT NULL,
  category_id         INT UNSIGNED NOT NULL,
  subject             VARCHAR(200) NOT NULL,
  description         TEXT NOT NULL,
  priority            ENUM('critical','high','normal','low') NOT NULL DEFAULT 'normal',
  status              ENUM('new','assigned','in_progress','awaiting_student','resolved','closed','reopened') NOT NULL DEFAULT 'new',
  current_office_id   INT UNSIGNED NOT NULL,
  current_assignee_id INT UNSIGNED NULL,
  deadline_at         DATETIME NULL,
  sla_paused_at       DATETIME NULL,                           -- set while awaiting_student
  is_overdue          TINYINT(1) NOT NULL DEFAULT 0,
  escalation_level    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  reminder1_sent_at   DATETIME NULL,                           -- stops duplicate reminders
  reminder2_sent_at   DATETIME NULL,
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at         DATETIME NULL,
  closed_at           DATETIME NULL,
  CONSTRAINT fk_t_student  FOREIGN KEY (student_id)          REFERENCES students(student_id),
  CONSTRAINT fk_t_category FOREIGN KEY (category_id)         REFERENCES query_categories(category_id),
  CONSTRAINT fk_t_office   FOREIGN KEY (current_office_id)   REFERENCES offices(office_id),
  CONSTRAINT fk_t_assignee FOREIGN KEY (current_assignee_id) REFERENCES users(user_id),
  INDEX idx_t_status_deadline (status, deadline_at),
  INDEX idx_t_office_status (current_office_id, status)
) ENGINE=InnoDB;

CREATE TABLE ticket_attachments (
  attachment_id  INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ticket_id      INT UNSIGNED NOT NULL,
  file_name      VARCHAR(200) NOT NULL,
  file_path      VARCHAR(300) NOT NULL,
  file_type      VARCHAR(50) NOT NULL,
  uploaded_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ta_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(ticket_id)
) ENGINE=InnoDB;

CREATE TABLE ticket_assignments (
  assignment_id     INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ticket_id         INT UNSIGNED NOT NULL,
  office_id         INT UNSIGNED NOT NULL,
  assigned_user_id  INT UNSIGNED NULL,
  assigned_by       INT UNSIGNED NULL,                         -- NULL = automatic routing
  reason            VARCHAR(255) NULL,
  is_current        TINYINT(1) NOT NULL DEFAULT 1,
  assigned_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tas_ticket FOREIGN KEY (ticket_id)        REFERENCES tickets(ticket_id),
  CONSTRAINT fk_tas_office FOREIGN KEY (office_id)        REFERENCES offices(office_id),
  CONSTRAINT fk_tas_user   FOREIGN KEY (assigned_user_id) REFERENCES users(user_id),
  CONSTRAINT fk_tas_by     FOREIGN KEY (assigned_by)      REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE ticket_responses (
  response_id   INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ticket_id     INT UNSIGNED NOT NULL,
  responder_id  INT UNSIGNED NOT NULL,
  message       TEXT NOT NULL,
  is_internal   TINYINT(1) NOT NULL DEFAULT 0,                 -- 1 = hidden from student
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tr_ticket    FOREIGN KEY (ticket_id)    REFERENCES tickets(ticket_id),
  CONSTRAINT fk_tr_responder FOREIGN KEY (responder_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE ticket_history (
  history_id       INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  ticket_id        INT UNSIGNED NOT NULL,
  previous_status  VARCHAR(30) NULL,
  new_status       VARCHAR(30) NOT NULL,
  changed_by       INT UNSIGNED NULL,                          -- NULL = system
  note             VARCHAR(255) NULL,
  changed_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_th_ticket FOREIGN KEY (ticket_id)  REFERENCES tickets(ticket_id),
  CONSTRAINT fk_th_user   FOREIGN KEY (changed_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
