USE lee_inc_school_system;

-- Explicitly assigns an eligible teacher (and optional preferred room) to a
-- subject taught in a particular stream. A teacher may have many assignments.
CREATE TABLE teaching_assignments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  stream_id BIGINT UNSIGNED NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  teacher_id BIGINT UNSIGNED NOT NULL,
  preferred_room_id BIGINT UNSIGNED NULL,
  active BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE KEY uq_stream_subject_teacher (stream_id, subject_id, teacher_id),
  CONSTRAINT fk_ta_stream FOREIGN KEY (stream_id) REFERENCES streams(id),
  CONSTRAINT fk_ta_subject FOREIGN KEY (subject_id) REFERENCES subjects(id),
  CONSTRAINT fk_ta_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_ta_room FOREIGN KEY (preferred_room_id) REFERENCES rooms(id)
) ENGINE=InnoDB;

-- Optional subject-specific room restrictions. A subject may use several
-- room types; if no rows exist, an ordinary classroom is allowed.
CREATE TABLE subject_room_types (
  subject_id BIGINT UNSIGNED NOT NULL,
  room_type ENUM('classroom','laboratory','computer_lab','library','hall','other') NOT NULL,
  PRIMARY KEY (subject_id, room_type),
  CONSTRAINT fk_srt_subject FOREIGN KEY (subject_id) REFERENCES subjects(id)
) ENGINE=InnoDB;

-- Teacher constraints can differ by day, beyond the weekly availability grid.
CREATE TABLE teacher_daily_limits (
  teacher_id BIGINT UNSIGNED NOT NULL,
  school_day_id BIGINT UNSIGNED NOT NULL,
  max_lessons TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (teacher_id, school_day_id),
  CONSTRAINT fk_tdl_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id),
  CONSTRAINT fk_tdl_day FOREIGN KEY (school_day_id) REFERENCES school_days(id)
) ENGINE=InnoDB;

-- Slot-level class restrictions (e.g. assembly, games, class meeting).
CREATE TABLE stream_slot_rules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  stream_id BIGINT UNSIGNED NOT NULL,
  school_day_id BIGINT UNSIGNED NOT NULL,
  period_id BIGINT UNSIGNED NOT NULL,
  rule_type ENUM('blocked','preferred') NOT NULL DEFAULT 'blocked',
  reason VARCHAR(160) NULL,
  CONSTRAINT fk_ssr_stream FOREIGN KEY (stream_id) REFERENCES streams(id),
  CONSTRAINT fk_ssr_day FOREIGN KEY (school_day_id) REFERENCES school_days(id),
  CONSTRAINT fk_ssr_period FOREIGN KEY (period_id) REFERENCES periods(id),
  INDEX idx_stream_slot_rule (stream_id, school_day_id, period_id)
) ENGINE=InnoDB;

-- Keep published timetable versions immutable by application policy. Drafts
-- may be regenerated; publishing creates a stable version for distribution.
