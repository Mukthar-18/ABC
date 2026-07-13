-- ============================================================
-- Smart College Management System - MySQL Database Schema
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================

CREATE DATABASE IF NOT EXISTS college_management
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE college_management;

-- ============================================================
-- 1. admin_users
-- ============================================================
CREATE TABLE admin_users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(100) NOT NULL,
  email         VARCHAR(191) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','faculty','student') NOT NULL DEFAULT 'student',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_users_role (role),
  INDEX idx_admin_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. departments
-- ============================================================
CREATE TABLE departments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(191) NOT NULL,
  code        VARCHAR(50) NOT NULL UNIQUE,
  description TEXT,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_departments_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. students
-- ============================================================
CREATE TABLE students (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id     VARCHAR(50) NOT NULL UNIQUE,
  first_name     VARCHAR(100) NOT NULL,
  last_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(191) NOT NULL UNIQUE,
  phone          VARCHAR(20),
  department_id  INT UNSIGNED,
  semester       TINYINT UNSIGNED,
  password_hash  VARCHAR(255) NOT NULL,
  profile_image  VARCHAR(255),
  status         ENUM('active','inactive','graduated','suspended') NOT NULL DEFAULT 'active',
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_students_student_id (student_id),
  INDEX idx_students_department (department_id),
  INDEX idx_students_status (status),
  INDEX idx_students_semester (semester),
  CONSTRAINT fk_students_department
    FOREIGN KEY (department_id) REFERENCES departments(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. faculty
-- ============================================================
CREATE TABLE faculty (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  faculty_id     VARCHAR(50) NOT NULL UNIQUE,
  first_name     VARCHAR(100) NOT NULL,
  last_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(191) NOT NULL UNIQUE,
  phone          VARCHAR(20),
  department_id  INT UNSIGNED,
  qualification  VARCHAR(255),
  password_hash  VARCHAR(255) NOT NULL,
  profile_image  VARCHAR(255),
  status         ENUM('active','inactive','on_leave') NOT NULL DEFAULT 'active',
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_faculty_faculty_id (faculty_id),
  INDEX idx_faculty_department (department_id),
  INDEX idx_faculty_status (status),
  CONSTRAINT fk_faculty_department
    FOREIGN KEY (department_id) REFERENCES departments(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. attendance
-- ============================================================
CREATE TABLE attendance (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  faculty_id INT UNSIGNED,
  date       DATE NOT NULL,
  status     ENUM('present','absent','late','leave') NOT NULL DEFAULT 'present',
  semester   TINYINT UNSIGNED,
  subject    VARCHAR(191),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attendance_student (student_id),
  INDEX idx_attendance_faculty (faculty_id),
  INDEX idx_attendance_date (date),
  INDEX idx_attendance_subject (subject),
  INDEX idx_attendance_semester (semester),
  UNIQUE KEY uk_attendance_student_date_subject (student_id, date, subject),
  CONSTRAINT fk_attendance_student
    FOREIGN KEY (student_id) REFERENCES students(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_attendance_faculty
    FOREIGN KEY (faculty_id) REFERENCES faculty(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. results
-- ============================================================
CREATE TABLE results (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id     INT UNSIGNED NOT NULL,
  subject        VARCHAR(191) NOT NULL,
  semester       TINYINT UNSIGNED,
  marks_obtained DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  total_marks    DECIMAL(8,2) NOT NULL DEFAULT 100.00,
  grade          VARCHAR(5),
  gpa            DECIMAL(3,2),
  exam_type      VARCHAR(50),
  exam_date      DATE,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_results_student (student_id),
  INDEX idx_results_subject (subject),
  INDEX idx_results_semester (semester),
  INDEX idx_results_exam_type (exam_type),
  CONSTRAINT fk_results_student
    FOREIGN KEY (student_id) REFERENCES students(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. fees
-- ============================================================
CREATE TABLE fees (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id      INT UNSIGNED NOT NULL,
  amount          DECIMAL(12,2) NOT NULL,
  paid_amount     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  due_date        DATE NOT NULL,
  payment_date    DATE,
  status          ENUM('paid','pending','partial') NOT NULL DEFAULT 'pending',
  payment_method  VARCHAR(50),
  transaction_id  VARCHAR(191),
  semester        TINYINT UNSIGNED,
  academic_year   VARCHAR(20),
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_fees_student (student_id),
  INDEX idx_fees_status (status),
  INDEX idx_fees_due_date (due_date),
  INDEX idx_fees_academic_year (academic_year),
  INDEX idx_fees_transaction (transaction_id),
  CONSTRAINT fk_fees_student
    FOREIGN KEY (student_id) REFERENCES students(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. notices
-- ============================================================
CREATE TABLE notices (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(255) NOT NULL,
  content     TEXT NOT NULL,
  category    VARCHAR(100),
  posted_by   INT UNSIGNED,
  attachment  VARCHAR(255),
  status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_notices_status (status),
  INDEX idx_notices_category (category),
  INDEX idx_notices_posted_by (posted_by),
  INDEX idx_notices_created_at (created_at),
  CONSTRAINT fk_notices_posted_by
    FOREIGN KEY (posted_by) REFERENCES admin_users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. timetable
-- ============================================================
CREATE TABLE timetable (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day_of_week     ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  subject         VARCHAR(191) NOT NULL,
  faculty_id      INT UNSIGNED,
  department_id   INT UNSIGNED,
  semester        TINYINT UNSIGNED,
  start_time      TIME NOT NULL,
  end_time        TIME NOT NULL,
  room            VARCHAR(50),
  academic_year   VARCHAR(20),
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_timetable_day (day_of_week),
  INDEX idx_timetable_faculty (faculty_id),
  INDEX idx_timetable_department (department_id),
  INDEX idx_timetable_semester (semester),
  INDEX idx_timetable_room (room),
  CONSTRAINT fk_timetable_faculty
    FOREIGN KEY (faculty_id) REFERENCES faculty(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_timetable_department
    FOREIGN KEY (department_id) REFERENCES departments(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. study_materials
-- ============================================================
CREATE TABLE study_materials (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title          VARCHAR(255) NOT NULL,
  description    TEXT,
  subject        VARCHAR(191),
  semester       TINYINT UNSIGNED,
  department_id  INT UNSIGNED,
  file_path      VARCHAR(255) NOT NULL,
  file_type      VARCHAR(50),
  uploaded_by    INT UNSIGNED,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_study_materials_subject (subject),
  INDEX idx_study_materials_semester (semester),
  INDEX idx_study_materials_department (department_id),
  INDEX idx_study_materials_file_type (file_type),
  CONSTRAINT fk_study_materials_department
    FOREIGN KEY (department_id) REFERENCES departments(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_study_materials_uploaded_by
    FOREIGN KEY (uploaded_by) REFERENCES admin_users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. nptel_links
-- ============================================================
CREATE TABLE nptel_links (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_name VARCHAR(255) NOT NULL,
  description TEXT,
  category    VARCHAR(100),
  url         VARCHAR(500) NOT NULL,
  thumbnail   VARCHAR(255),
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_nptel_category (category),
  INDEX idx_nptel_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. social_media_links
-- ============================================================
CREATE TABLE social_media_links (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  platform   VARCHAR(100) NOT NULL,
  url        VARCHAR(500) NOT NULL,
  icon       VARCHAR(255),
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_social_platform (platform),
  INDEX idx_social_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. gallery
-- ============================================================
CREATE TABLE gallery (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(255) NOT NULL,
  image_path  VARCHAR(255) NOT NULL,
  category    VARCHAR(100),
  uploaded_by INT UNSIGNED,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_gallery_category (category),
  INDEX idx_gallery_uploaded_by (uploaded_by),
  CONSTRAINT fk_gallery_uploaded_by
    FOREIGN KEY (uploaded_by) REFERENCES admin_users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. settings
-- ============================================================
CREATE TABLE settings (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key  VARCHAR(191) NOT NULL UNIQUE,
  setting_value TEXT NOT NULL,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. focus_mode_settings
-- ============================================================
CREATE TABLE focus_mode_settings (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key   VARCHAR(191) NOT NULL,
  setting_value TEXT NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_focus_mode_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 16. contact_info
-- ============================================================
CREATE TABLE contact_info (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type       VARCHAR(100) NOT NULL,
  value      VARCHAR(255) NOT NULL,
  icon       VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_contact_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 17. homepage_banner
-- ============================================================
CREATE TABLE homepage_banner (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(255) NOT NULL,
  subtitle    VARCHAR(255),
  image_path  VARCHAR(255) NOT NULL,
  link        VARCHAR(500),
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_banner_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 18. notifications
-- ============================================================
CREATE TABLE notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  user_type  ENUM('admin','faculty','student') NOT NULL,
  title      VARCHAR(255) NOT NULL,
  message    TEXT,
  type       VARCHAR(50),
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user (user_id, user_type),
  INDEX idx_notifications_read (is_read),
  INDEX idx_notifications_type (type),
  INDEX idx_notifications_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Default Data
-- ============================================================

-- Default admin user: admin@college.com / admin123
-- The bcrypt hash below corresponds to password "admin123"
INSERT INTO admin_users (username, email, password_hash, role) VALUES
('Admin', 'admin@college.com', '$2a$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'admin');

-- Sample departments
INSERT INTO departments (name, code, description) VALUES
('Computer Science & Engineering', 'CSE', 'Department of Computer Science and Engineering'),
('Electronics & Communication Engineering', 'ECE', 'Department of Electronics and Communication Engineering'),
('Mechanical Engineering', 'ME', 'Department of Mechanical Engineering'),
('Civil Engineering', 'CE', 'Department of Civil Engineering'),
('Electrical Engineering', 'EE', 'Department of Electrical Engineering'),
('Information Technology', 'IT', 'Department of Information Technology');

-- Default settings
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'Smart College Management System'),
('site_description', 'A comprehensive platform for managing college operations'),
('academic_year', '2025-2026'),
('current_semester', '1'),
('college_address', '123 Education Lane, Knowledge City'),
('college_phone', '+1-234-567-8900'),
('college_email', 'info@college.edu'),
('exam_grade_a_min', '90'),
('exam_grade_b_min', '80'),
('exam_grade_c_min', '70'),
('exam_grade_d_min', '60'),
('passing_marks', '40');
