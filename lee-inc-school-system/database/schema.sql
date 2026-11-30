CREATE DATABASE IF NOT EXISTS lee_inc_school_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lee_inc_school_system;

CREATE TABLE schools (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  code VARCHAR(40) NOT NULL UNIQUE,
  county VARCHAR(100) NULL,
  timezone VARCHAR(60) NOT NULL DEFAULT 'Africa/Nairobi',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('platform_admin','school_admin','timetable_admin','teacher') NOT NULL DEFAULT 'teacher',
  active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_school_email (school_id, email),
  CONSTRAINT fk_users_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE academic_years (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(40) NOT NULL,
  starts_on DATE NULL,
  ends_on DATE NULL,
  active BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_year_school FOREIGN KEY (school_id) REFERENCES schools(id),
  UNIQUE KEY uq_school_year (school_id, name)
) ENGINE=InnoDB;

CREATE TABLE school_days (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  day_number TINYINT UNSIGNED NOT NULL,
  day_name VARCHAR(12) NOT NULL,
  UNIQUE KEY uq_school_day (school_id, day_number),
  CONSTRAINT fk_days_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE periods (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  period_number TINYINT UNSIGNED NOT NULL,
  label VARCHAR(40) NOT NULL,
  starts_at TIME NOT NULL,
  ends_at TIME NOT NULL,
  period_type ENUM('lesson','break','lunch','assembly','other') NOT NULL DEFAULT 'lesson',
  UNIQUE KEY uq_school_period (school_id, period_number),
  CONSTRAINT fk_periods_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE classes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  level VARCHAR(40) NULL,
  UNIQUE KEY uq_school_class (school_id, name),
  CONSTRAINT fk_classes_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE streams (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(40) NOT NULL,
  UNIQUE KEY uq_class_stream (class_id, name),
  CONSTRAINT fk_stream_class FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB;

CREATE TABLE teachers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  staff_number VARCHAR(40) NULL,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NULL,
  max_lessons_per_day TINYINT UNSIGNED NOT NULL DEFAULT 6,
  max_lessons_per_week SMALLINT UNSIGNED NULL,
  active BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE KEY uq_school_staff (school_id, staff_number),
  CONSTRAINT fk_teachers_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE subjects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NULL,
  name VARCHAR(100) NOT NULL,
  requires_special_room BOOLEAN NOT NULL DEFAULT FALSE,
  UNIQUE KEY uq_school_subject (school_id, name),
  CONSTRAINT fk_subjects_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE teacher_subjects (
  teacher_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (teacher_id, subject_id),
  CONSTRAINT fk_ts_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_ts_subject FOREIGN KEY (subject_id) REFERENCES subjects(id)
) ENGINE=InnoDB;

CREATE TABLE rooms (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  room_type ENUM('classroom','laboratory','computer_lab','library','hall','other') NOT NULL DEFAULT 'classroom',
  capacity SMALLINT UNSIGNED NULL,
  UNIQUE KEY uq_school_room (school_id, name),
  CONSTRAINT fk_rooms_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

CREATE TABLE class_subject_requirements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  stream_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  lessons_per_week TINYINT UNSIGNED NOT NULL,
  preferred_double_lessons TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_stream_subject (stream_id, subject_id),
  CONSTRAINT fk_req_stream FOREIGN KEY (stream_id) REFERENCES streams(id),
  CONSTRAINT fk_req_subject FOREIGN KEY (subject_id) REFERENCES subjects(id)
) ENGINE=InnoDB;

CREATE TABLE teacher_availability (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  teacher_id BIGINT UNSIGNED NOT NULL,
  school_day_id BIGINT UNSIGNED NOT NULL,
  period_id BIGINT UNSIGNED NOT NULL,
  available BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE KEY uq_teacher_slot (teacher_id, school_day_id, period_id),
  CONSTRAINT fk_av_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_av_day FOREIGN KEY (school_day_id) REFERENCES school_days(id),
  CONSTRAINT fk_av_period FOREIGN KEY (period_id) REFERENCES periods(id)
) ENGINE=InnoDB;

CREATE TABLE timetable_versions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id BIGINT UNSIGNED NOT NULL,
  academic_year_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tv_school FOREIGN KEY (school_id) REFERENCES schools(id),
  CONSTRAINT fk_tv_year FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
) ENGINE=InnoDB;

CREATE TABLE timetable_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  timetable_version_id BIGINT UNSIGNED NOT NULL,
  stream_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  teacher_id BIGINT UNSIGNED NOT NULL,
  room_id BIGINT UNSIGNED NULL,
  school_day_id BIGINT UNSIGNED NOT NULL,
  period_id BIGINT UNSIGNED NOT NULL,
  lesson_group_key VARCHAR(64) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_te_version FOREIGN KEY (timetable_version_id) REFERENCES timetable_versions(id),
  CONSTRAINT fk_te_stream FOREIGN KEY (stream_id) REFERENCES streams(id),
  CONSTRAINT fk_te_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_te_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_te_room FOREIGN KEY (room_id) REFERENCES rooms(id),
  CONSTRAINT fk_te_day FOREIGN KEY (school_day_id) REFERENCES school_days(id),
  CONSTRAINT fk_te_period FOREIGN KEY (period_id) REFERENCES periods(id),
  INDEX idx_class_slot (timetable_version_id, stream_id, school_day_id, period_id),
  INDEX idx_teacher_slot (timetable_version_id, teacher_id, school_day_id, period_id),
  INDEX idx_room_slot (timetable_version_id, room_id, school_day_id, period_id)
) ENGINE=InnoDB;

-- Seed a standard Monday-Friday week for a newly created school in the setup workflow.
