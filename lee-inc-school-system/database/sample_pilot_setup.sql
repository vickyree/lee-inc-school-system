-- OPTIONAL DEVELOPMENT SEED ONLY.
-- Run after schema.sql and migrations/001_timetable_engine.sql and 002_pilot_timetable_settings.sql.
-- Change school name/code, academic year, and every sample time to match the pilot school.
USE lee_inc_school_system;

INSERT INTO schools (id, name, code, county) VALUES (1, 'Lee Inc. Pilot School', 'LEE-PILOT', 'Kenya')
ON DUPLICATE KEY UPDATE name=VALUES(name), county=VALUES(county);
INSERT INTO academic_years (school_id, name, active) VALUES (1, '2027', TRUE)
ON DUPLICATE KEY UPDATE active=TRUE;
INSERT INTO school_timetable_settings (school_id, school_days_per_week, teaching_periods_per_day, lesson_duration_mode, allow_double_lessons, stream_mode)
VALUES (1,5,8,'variable',TRUE,'both') ON DUPLICATE KEY UPDATE school_days_per_week=5, teaching_periods_per_day=8, lesson_duration_mode='variable', allow_double_lessons=TRUE, stream_mode='both';

INSERT INTO school_days (school_id,day_number,day_name) VALUES
(1,1,'Monday'),(1,2,'Tuesday'),(1,3,'Wednesday'),(1,4,'Thursday'),(1,5,'Friday')
ON DUPLICATE KEY UPDATE day_name=VALUES(day_name);

-- Illustrative times only: 8 teaching periods with variable durations and separate breaks.
-- Replace these with the actual school's bell schedule before use.
INSERT INTO periods (school_id,period_number,label,starts_at,ends_at,period_type) VALUES
(1,1,'Period 1','08:00:00','08:35:00','lesson'),
(1,2,'Period 2','08:35:00','09:15:00','lesson'),
(1,3,'Period 3','09:15:00','09:55:00','lesson'),
(1,4,'Break','09:55:00','10:15:00','break'),
(1,5,'Period 4','10:15:00','10:55:00','lesson'),
(1,6,'Period 5','10:55:00','11:35:00','lesson'),
(1,7,'Period 6','11:35:00','12:15:00','lesson'),
(1,8,'Lunch','12:15:00','13:00:00','lunch'),
(1,9,'Period 7','13:00:00','13:40:00','lesson'),
(1,10,'Period 8','13:40:00','14:25:00','lesson')
ON DUPLICATE KEY UPDATE label=VALUES(label), starts_at=VALUES(starts_at), ends_at=VALUES(ends_at), period_type=VALUES(period_type);
