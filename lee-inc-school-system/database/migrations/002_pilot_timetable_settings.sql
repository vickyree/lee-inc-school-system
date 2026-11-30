USE lee_inc_school_system;

-- Five-day, eight-teaching-period pilot. Each period has its own start/end time,
-- so lesson duration is variable. Breaks/lunch are represented as non-lesson rows.
CREATE TABLE IF NOT EXISTS school_timetable_settings (
  school_id BIGINT UNSIGNED PRIMARY KEY,
  school_days_per_week TINYINT UNSIGNED NOT NULL DEFAULT 5,
  teaching_periods_per_day TINYINT UNSIGNED NOT NULL DEFAULT 8,
  lesson_duration_mode ENUM('fixed','variable') NOT NULL DEFAULT 'variable',
  allow_double_lessons BOOLEAN NOT NULL DEFAULT TRUE,
  stream_mode ENUM('single','multiple','both') NOT NULL DEFAULT 'both',
  CONSTRAINT fk_sts_school FOREIGN KEY (school_id) REFERENCES schools(id)
) ENGINE=InnoDB;

-- Make sure each school can store five weekdays and eight teaching periods.
-- Insert day and period rows through the school setup screen; actual clock times
-- must be confirmed by each school rather than assumed by the software.
