# Lee Inc. School System — Starter Foundation

This is the first foundation for the Lee Inc. School System MVP.

## Chosen approach
- PHP 8.2+ and MySQL 8 / MariaDB
- Responsive web interface
- PWA foundation so Android users can install the website
- A later dedicated Android app can use the same backend API

## Included
- Initial MySQL schema for multiple schools
- PHP PDO database connection example
- Minimal responsive landing page
- PWA manifest and service worker starter

## Setup
1. Install a local PHP/MySQL environment (XAMPP is suitable for learning).
2. Create a database named `lee_inc_school_system`.
3. Import `database/schema.sql` using phpMyAdmin.
4. Copy `app/config.example.php` to `app/config.php` and enter your database credentials.
5. Serve the `public` directory through Apache/PHP. Do not expose the `app` or `database` directories publicly.

This is a foundation, not yet a production-ready application. Authentication, authorization, validation, audit logs, backups, and the timetable generator must be implemented and tested before real school data is entered.

## Timetable generator (pilot implementation)
The first timetable generator is implemented in `app/Timetable/Generator.php` and exposed through `public/timetable.php` and `public/timetable-view.php`.

### Pilot configuration
- Monday to Friday (5 days)
- 8 teaching periods per day
- Variable period durations: each period has its own `starts_at` and `ends_at`
- Double lessons enabled; a requested double occupies two adjacent teaching periods
- Both single-stream and multi-stream grades are supported through the `streams` table

### Install/update
1. Import `database/schema.sql`.
2. Import `database/migrations/001_timetable_engine.sql`.
3. Import `database/migrations/002_pilot_timetable_settings.sql`.
4. For a disposable local demo only, import `database/sample_pilot_setup.sql`. Replace the example school and bell times with the pilot school's actual details.
5. Copy `app/config.example.php` to `app/config.php`, then enter database credentials. Keep `config.php` private and outside version control.
6. Configure Apache's document root to `public/`, then open `timetable.php` after school login has been implemented. For local-only development, the sample config uses school ID 1.

### Data required before generation
Create classes and streams; add subjects; register teachers; add `teaching_assignments` for each stream/subject/eligible teacher; set each stream's `class_subject_requirements`; configure rooms where needed; and enter teacher availability where restrictions apply. The generator saves a draft and the view page supports browser printing / Save as PDF.

### Current implementation limits
This is an MVP scheduling engine, not yet production-ready. It uses randomized constraint-aware greedy placement with repeated attempts; it does not guarantee a solution exists or find every possible solution. It currently generates one draft per request, and needs a proper authenticated admin workflow, edit/repair UI, publishing controls, automated tests, audit trail, backups, and load testing before use with live school records. Teacher availability is treated as unrestricted when no availability row exists. The sample seed times are illustrative only.
