/* =======================================================================
   Origin Driving School — FULL DATABASE SCHEMA (MySQL 8.0+)
   File: sql/database_schema.sql
   Engine: InnoDB, Charset: utf8mb4 (4-byte), Collation utf8mb4_unicode_ci
   ======================================================================= */

-- Safety first
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0;

-- (Optional) Create database and use it
-- CREATE DATABASE IF NOT EXISTS origin_driving_school
--   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE origin_driving_school;

-- -----------------------------------------------------------------------
-- Users
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  user_id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name        VARCHAR(100)      NOT NULL,
  last_name         VARCHAR(100)      NOT NULL,
  email             VARCHAR(255)      NOT NULL,
  phone             VARCHAR(40)       NULL,
  password_hash     VARCHAR(255)      NOT NULL,
  -- user_type is the role used by your app: admin, staff, instructor, student
  user_type         ENUM('admin','staff','instructor','student') NOT NULL DEFAULT 'student',
  is_active         TINYINT(1)        NOT NULL DEFAULT 1,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_type_active (user_type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- For password reset flow used by /pages/auth/forgot-password.php
DROP TABLE IF EXISTS password_resets;
CREATE TABLE password_resets (
  id                BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  email             VARCHAR(255)      NOT NULL,
  token             VARCHAR(255)      NOT NULL,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_pwreset_email (email),
  INDEX idx_pwreset_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Branches
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS branches;
CREATE TABLE branches (
  branch_id         INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  name              VARCHAR(150)      NOT NULL,
  address_line1     VARCHAR(200)      NULL,
  address_line2     VARCHAR(200)      NULL,
  city              VARCHAR(120)      NULL,
  state             VARCHAR(120)      NULL,
  postcode          VARCHAR(20)       NULL,
  phone             VARCHAR(40)       NULL,
  email             VARCHAR(255)      NULL,
  is_active         TINYINT(1)        NOT NULL DEFAULT 1,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (branch_id),
  KEY idx_branches_active (is_active, city, state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Instructors
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS instructors;
CREATE TABLE instructors (
  instructor_id     INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED      NOT NULL,
  branch_id         INT UNSIGNED      NULL,
  status            ENUM('pending','active','inactive') NOT NULL DEFAULT 'active',
  license_number    VARCHAR(100)      NULL,
  notes             TEXT              NULL,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (instructor_id),
  UNIQUE KEY uq_instructors_user (user_id),
  KEY idx_instructors_branch (branch_id),
  CONSTRAINT fk_instructors_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_instructors_branch
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: Availability preferences (used by /pages/instructor/availability.php)
DROP TABLE IF EXISTS instructor_availability;
CREATE TABLE instructor_availability (
  availability_id    BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  instructor_id      INT UNSIGNED     NOT NULL,
  weekday            TINYINT UNSIGNED NOT NULL, -- 0=Sun..6=Sat
  start_time         TIME             NOT NULL,
  end_time           TIME             NOT NULL,
  is_available       TINYINT(1)       NOT NULL DEFAULT 1,
  created_at         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME         NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (availability_id),
  UNIQUE KEY uq_instructor_day_span (instructor_id, weekday, start_time, end_time),
  CONSTRAINT fk_avail_instructor
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CHECK (weekday BETWEEN 0 AND 6),
  CHECK (start_time < end_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Students
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS students;
CREATE TABLE students (
  student_id        INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED      NOT NULL,
  license_number    VARCHAR(100)      NULL,
  license_status    ENUM('none','learner','provisional','full') NOT NULL DEFAULT 'none',
  emergency_contact_name  VARCHAR(150) NULL,
  emergency_contact_phone VARCHAR(40)  NULL,
  medical_conditions      TEXT         NULL,
  preferred_instructor_id INT UNSIGNED NULL,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (student_id),
  UNIQUE KEY uq_students_user (user_id),
  KEY idx_students_license (license_status),
  KEY idx_students_preferred (preferred_instructor_id),
  CONSTRAINT fk_students_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_students_preferred
    FOREIGN KEY (preferred_instructor_id) REFERENCES instructors(instructor_id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Vehicles
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS vehicles;
CREATE TABLE vehicles (
  vehicle_id        INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  branch_id         INT UNSIGNED      NULL,
  make              VARCHAR(100)      NOT NULL,
  model             VARCHAR(100)      NOT NULL,
  plate_number      VARCHAR(40)       NOT NULL,
  transmission      ENUM('auto','manual') NOT NULL DEFAULT 'auto',
  status            ENUM('active','maintenance','retired') NOT NULL DEFAULT 'active',
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (vehicle_id),
  UNIQUE KEY uq_vehicles_plate (plate_number),
  KEY idx_vehicles_branch (branch_id),
  KEY idx_vehicles_status (status),
  CONSTRAINT fk_vehicles_branch
    FOREIGN KEY (branch_id) REFERENCES branches(branch_id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Courses
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS courses;
CREATE TABLE courses (
  course_id         INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  name              VARCHAR(150)      NOT NULL,
  description       TEXT              NULL,
  duration_minutes  INT UNSIGNED      NULL,           -- e.g., 60, 90
  price             DECIMAL(10,2)     NOT NULL DEFAULT 0.00,
  is_active         TINYINT(1)        NOT NULL DEFAULT 1,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (course_id),
  UNIQUE KEY uq_courses_name (name),
  KEY idx_courses_active (is_active, price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Lessons (scheduled/actual lessons)
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS lessons;
CREATE TABLE lessons (
  lesson_id         BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  student_id        INT UNSIGNED      NOT NULL,
  instructor_id     INT UNSIGNED      NOT NULL,
  vehicle_id        INT UNSIGNED      NULL,
  course_id         INT UNSIGNED      NULL,
  start_time        DATETIME          NOT NULL,
  end_time          DATETIME          NOT NULL,
  status            ENUM('scheduled','completed','cancelled','no_show') NOT NULL DEFAULT 'scheduled',
  notes             TEXT              NULL,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (lesson_id),
  KEY idx_lessons_times (start_time, end_time),
  KEY idx_lessons_instructor (instructor_id, start_time),
  KEY idx_lessons_student (student_id, start_time),
  CONSTRAINT fk_lessons_student
    FOREIGN KEY (student_id) REFERENCES students(student_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_lessons_instructor
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_lessons_vehicle
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_lessons_course
    FOREIGN KEY (course_id) REFERENCES courses(course_id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CHECK (start_time < end_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Bookings (pre-lesson booking requests)
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS bookings;
CREATE TABLE bookings (
  booking_id        BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  student_id        INT UNSIGNED      NOT NULL,
  instructor_id     INT UNSIGNED      NULL,   -- may be unassigned initially
  desired_time      DATETIME          NULL,   -- single timestamp (or use desired_date + time)
  status            ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  notes             TEXT              NULL,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (booking_id),
  KEY idx_bookings_status (status, created_at),
  KEY idx_bookings_student (student_id, created_at),
  KEY idx_bookings_instructor (instructor_id, created_at),
  CONSTRAINT fk_bookings_student
    FOREIGN KEY (student_id) REFERENCES students(student_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_bookings_instructor
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Invoicing / Payments
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS invoices;
CREATE TABLE invoices (
  invoice_id        BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  student_id        INT UNSIGNED      NOT NULL,
  total_amount      DECIMAL(10,2)     NOT NULL,
  status            ENUM('unpaid','partially_paid','paid','void') NOT NULL DEFAULT 'unpaid',
  due_date          DATE              NULL,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (invoice_id),
  KEY idx_invoices_student (student_id, status),
  KEY idx_invoices_status (status),
  CONSTRAINT fk_invoices_student
    FOREIGN KEY (student_id) REFERENCES students(student_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS invoice_items;
CREATE TABLE invoice_items (
  invoice_item_id   BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  invoice_id        BIGINT UNSIGNED   NOT NULL,
  description       VARCHAR(255)      NOT NULL,
  qty               DECIMAL(10,2)     NOT NULL DEFAULT 1.00,
  unit_price        DECIMAL(10,2)     NOT NULL DEFAULT 0.00,
  amount            DECIMAL(10,2)     NOT NULL DEFAULT 0.00, -- qty*unit_price (denormalized for simplicity)
  PRIMARY KEY (invoice_item_id),
  KEY idx_invoice_items_invoice (invoice_id),
  CONSTRAINT fk_invoice_items_invoice
    FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CHECK (qty >= 0), CHECK (unit_price >= 0), CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS payments;
CREATE TABLE payments (
  payment_id        BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  invoice_id        BIGINT UNSIGNED   NOT NULL,
  amount            DECIMAL(10,2)     NOT NULL,
  method            ENUM('card','cash','bank') NOT NULL DEFAULT 'card',
  reference         VARCHAR(100)      NULL,
  paid_at           DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (payment_id),
  KEY idx_payments_invoice (invoice_id),
  KEY idx_payments_paid_at (paid_at),
  CONSTRAINT fk_payments_invoice
    FOREIGN KEY (invoice_id) REFERENCES invoices(invoice_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Notifications
-- -----------------------------------------------------------------------
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
  notification_id   BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  user_id           INT UNSIGNED      NOT NULL,
  title             VARCHAR(150)      NOT NULL,
  message           TEXT              NOT NULL,
  type              ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  is_read           TINYINT(1)        NOT NULL DEFAULT 0,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id),
  KEY idx_notifications_user (user_id, is_read, created_at),
  CONSTRAINT fk_notifications_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------
-- Helpful VIEWs (optional, for reporting)
-- -----------------------------------------------------------------------
DROP VIEW IF EXISTS v_lessons_full;
CREATE VIEW v_lessons_full AS
SELECT
  l.lesson_id, l.start_time, l.end_time, l.status, l.notes,
  s.student_id, su.first_name AS student_first_name, su.last_name AS student_last_name, su.email AS student_email,
  i.instructor_id, iu.first_name AS instructor_first_name, iu.last_name AS instructor_last_name, iu.email AS instructor_email,
  v.vehicle_id, v.make AS vehicle_make, v.model AS vehicle_model, v.plate_number,
  c.course_id, c.name AS course_name, c.price AS course_price
FROM lessons l
JOIN students s     ON s.student_id = l.student_id
JOIN users su       ON su.user_id   = s.user_id
JOIN instructors i  ON i.instructor_id = l.instructor_id
JOIN users iu       ON iu.user_id   = i.user_id
LEFT JOIN vehicles v ON v.vehicle_id = l.vehicle_id
LEFT JOIN courses  c ON c.course_id  = l.course_id;

-- -----------------------------------------------------------------------
-- TRIGGERs (optional): auto update invoice.status to 'paid' when fully paid
-- (Pages already do this; trigger provides a safety net.)
-- -----------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_payments_after_insert;
DELIMITER $$
CREATE TRIGGER trg_payments_after_insert
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
  DECLARE tot DECIMAL(10,2);
  DECLARE paid DECIMAL(10,2);

  SELECT total_amount INTO tot FROM invoices WHERE invoice_id = NEW.invoice_id;
  SELECT COALESCE(SUM(amount),0) INTO paid FROM payments WHERE invoice_id = NEW.invoice_id;

  IF paid >= tot THEN
    UPDATE invoices SET status='paid', updated_at=CURRENT_TIMESTAMP WHERE invoice_id = NEW.invoice_id;
  ELSE
    UPDATE invoices SET status='partially_paid', updated_at=CURRENT_TIMESTAMP WHERE invoice_id = NEW.invoice_id;
  END IF;
END$$
DELIMITER ;


-- -----------------------------------------------------------------------
-- Finalize
-- -----------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET SQL_NOTES=@OLD_SQL_NOTES;

-- ============================ END OF SCHEMA =============================
