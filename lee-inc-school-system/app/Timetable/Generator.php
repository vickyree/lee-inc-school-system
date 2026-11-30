<?php
declare(strict_types=1);

/**
 * Constraint-aware timetable generator for Lee Inc.
 * Uses period slots (not fixed minutes), so each period may have its own duration.
 * Double lessons occupy two consecutive lesson periods on the same day.
 */
final class TimetableGenerator
{
    public function __construct(private PDO $db, private int $schoolId) {}

    public function generate(int $academicYearId, string $name = 'Generated timetable', int $attempts = 250): array
    {
        $settings = $this->all('SELECT school_days_per_week, teaching_periods_per_day, allow_double_lessons FROM school_timetable_settings WHERE school_id=?', [$this->schoolId]);
        $settings = $settings[0] ?? ['school_days_per_week'=>5, 'teaching_periods_per_day'=>8, 'allow_double_lessons'=>1];
        $days = $this->all('SELECT id, day_number, day_name FROM school_days WHERE school_id=? ORDER BY day_number', [$this->schoolId]);
        $periods = $this->all("SELECT id, period_number, label, starts_at, ends_at, period_type FROM periods WHERE school_id=? ORDER BY period_number", [$this->schoolId]);
        if (count($days) !== (int)$settings['school_days_per_week']) throw new RuntimeException('The configured school-day count does not match the school calendar.');
        $lessonPeriods = array_values(array_filter($periods, fn($p) => $p['period_type'] === 'lesson'));
        if (count($lessonPeriods) !== (int)$settings['teaching_periods_per_day']) throw new RuntimeException('The number of teaching periods does not match the school timetable settings. Breaks and lunch should be separate non-teaching periods.');

        $requirements = $this->all(
            'SELECT r.stream_id, st.name AS stream_name, c.name AS class_name, s.id AS subject_id, s.name AS subject_name, s.requires_special_room, r.lessons_per_week, r.preferred_double_lessons
             FROM class_subject_requirements r JOIN streams st ON st.id=r.stream_id JOIN classes c ON c.id=st.class_id JOIN subjects s ON s.id=r.subject_id
             WHERE c.school_id=? ORDER BY r.stream_id, s.name', [$this->schoolId]
        );
        if (!$requirements) throw new RuntimeException('No weekly subject requirements found. Add classes, streams, subjects and lessons per week first.');

        $assignments = $this->all(
            'SELECT ta.stream_id, ta.subject_id, t.id AS teacher_id, t.full_name AS teacher_name, t.max_lessons_per_day, t.max_lessons_per_week, ta.preferred_room_id
             FROM teaching_assignments ta JOIN teachers t ON t.id=ta.teacher_id
             JOIN streams st ON st.id=ta.stream_id JOIN classes c ON c.id=st.class_id
             WHERE c.school_id=? AND ta.active=1 AND t.active=1', [$this->schoolId]
        );
        $rooms = $this->all('SELECT id, name, room_type FROM rooms WHERE school_id=? ORDER BY name', [$this->schoolId]);
        $availability = $this->all('SELECT teacher_id, school_day_id, period_id, available FROM teacher_availability', []);
        $dailyLimits = $this->all('SELECT teacher_id, school_day_id, max_lessons FROM teacher_daily_limits', []);
        $blocked = $this->all("SELECT stream_id, school_day_id, period_id FROM stream_slot_rules WHERE rule_type='blocked'", []);
        $roomTypes = $this->all('SELECT subject_id, room_type FROM subject_room_types', []);

        $assignmentMap = [];
        foreach ($assignments as $a) $assignmentMap[$a['stream_id'].':'.$a['subject_id']][] = $a;
        $availMap = []; foreach ($availability as $a) $availMap[$a['teacher_id'].':'.$a['school_day_id'].':'.$a['period_id']] = (bool)$a['available'];
        $dailyMap = []; foreach ($dailyLimits as $a) $dailyMap[$a['teacher_id'].':'.$a['school_day_id']] = (int)$a['max_lessons'];
        $blockedMap = []; foreach ($blocked as $b) $blockedMap[$b['stream_id'].':'.$b['school_day_id'].':'.$b['period_id']] = true;
        $typeMap = []; foreach ($roomTypes as $r) $typeMap[$r['subject_id']][] = $r['room_type'];

        $tasks = [];
        $warnings = [];
        foreach ($requirements as $r) {
            $key = $r['stream_id'].':'.$r['subject_id'];
            $eligible = $assignmentMap[$key] ?? [];
            if (!$eligible) throw new RuntimeException("No teacher assignment for {$r['class_name']} {$r['stream_name']} – {$r['subject_name']}.");
            $allowedRooms = array_values(array_filter($rooms, function($room) use ($r, $typeMap, $eligible) {
                if ($eligible && count(array_filter($eligible, fn($a) => $a['preferred_room_id'] !== null)) > 0) {
                    $preferred = array_filter($eligible, fn($a) => $a['preferred_room_id'] !== null);
                    foreach ($preferred as $a) if ((int)$a['preferred_room_id'] === (int)$room['id']) return true;
                }
                $types = $typeMap[$r['subject_id']] ?? [];
                return !$types || in_array($room['room_type'], $types, true);
            }));
            if ((bool)$r['requires_special_room'] && !$allowedRooms) throw new RuntimeException("No suitable room configured for {$r['subject_name']} ({$r['class_name']} {$r['stream_name']}).");
            $pairs = !empty($settings['allow_double_lessons']) ? min((int)$r['preferred_double_lessons'], intdiv((int)$r['lessons_per_week'], 2)) : 0;
            for ($i=0; $i<$pairs; $i++) $tasks[] = $this->task($r, $eligible, $allowedRooms, 2);
            for ($i=$pairs*2; $i<(int)$r['lessons_per_week']; $i++) $tasks[] = $this->task($r, $eligible, $allowedRooms, 1);
        }

        // Most constrained tasks first; randomized tie-breaking gives the search multiple layouts.
        $best = null;
        for ($attempt=0; $attempt<$attempts; $attempt++) {
            $work = $tasks;
            shuffle($work);
            usort($work, fn($a,$b) => (count($a['teachers'])*max(1,count($a['rooms'])) <=> count($b['teachers'])*max(1,count($b['rooms']))));
            $result = $this->place($work, $days, $lessonPeriods, $availMap, $dailyMap, $blockedMap);
            if ($result !== null) { $best = $result; break; }
        }
        if ($best === null) throw new RuntimeException('The timetable could not be completed without clashes. Check teacher availability, weekly lesson totals, daily limits, room restrictions and double lessons. Try relaxing a restriction.');

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("INSERT INTO timetable_versions (school_id, academic_year_id, name, status) VALUES (?, ?, ?, 'draft')");
            $stmt->execute([$this->schoolId, $academicYearId, $name]);
            $versionId = (int)$this->db->lastInsertId();
            $insert = $this->db->prepare('INSERT INTO timetable_entries (timetable_version_id, stream_id, subject_id, teacher_id, room_id, school_day_id, period_id, lesson_group_key) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($best as $entry) $insert->execute([$versionId,$entry['stream_id'],$entry['subject_id'],$entry['teacher_id'],$entry['room_id'],$entry['day_id'],$entry['period_id'],$entry['group_key']]);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }

        return ['version_id'=>$versionId, 'entries'=>count($best), 'expected_entries'=>array_sum(array_map(fn($r)=>(int)$r['lessons_per_week'], $requirements)), 'warnings'=>$warnings];
    }

    private function task(array $r, array $teachers, array $rooms, int $length): array
    { return ['stream_id'=>(int)$r['stream_id'],'class_name'=>$r['class_name'],'stream_name'=>$r['stream_name'],'subject_id'=>(int)$r['subject_id'],'subject_name'=>$r['subject_name'],'teachers'=>$teachers,'rooms'=>$rooms,'length'=>$length]; }

    private function place(array $tasks, array $days, array $periods, array $availability, array $dailyLimits, array $blocked): ?array
    {
        $occupiedClass=$occupiedTeacher=$occupiedRoom=$teacherDay=$teacherWeek=[]; $placed=[];
        $periodCount=count($periods);
        foreach ($tasks as $task) {
            $candidates=[];
            foreach ($days as $day) for ($i=0; $i<$periodCount; $i++) {
                if ($task['length']===2 && $i===$periodCount-1) continue;
                $block=array_slice($periods,$i,$task['length']); if (count($block)!==$task['length']) continue;
                $contiguous=true; for($j=1;$j<count($block);$j++) if ((int)$block[$j]['period_number'] !== (int)$block[$j-1]['period_number']+1) $contiguous=false;
                if(!$contiguous) continue;
                $slots=[]; foreach($block as $p) $slots[]=['day'=>$day,'period'=>$p];
                foreach($task['teachers'] as $teacher) foreach($task['rooms'] ?: [['id'=>null,'name'=>'','room_type'=>'classroom']] as $room) {
                    $ok=true;
                    foreach($slots as $slot) {
                        $d=(int)$slot['day']['id']; $p=(int)$slot['period']['id']; $t=(int)$teacher['teacher_id'];
                        if(isset($occupiedClass[$task['stream_id'].':'.$d.':'.$p]) || isset($occupiedTeacher[$t.':'.$d.':'.$p]) || ($room['id']!==null && isset($occupiedRoom[$room['id'].':'.$d.':'.$p])) || isset($blocked[$task['stream_id'].':'.$d.':'.$p]) || (isset($availability[$t.':'.$d.':'.$p]) && !$availability[$t.':'.$d.':'.$p])) {$ok=false;break;}
                    }
                    $t=(int)$teacher['teacher_id']; $d=(int)$day['id']; $limit=$dailyLimits[$t.':'.$d] ?? (int)$teacher['max_lessons_per_day'];
                    if (($teacherDay[$t.':'.$d]??0)+$task['length']>$limit) $ok=false;
                    if ($teacher['max_lessons_per_week']!==null && ($teacherWeek[$t]??0)+$task['length']>(int)$teacher['max_lessons_per_week']) $ok=false;
                    if($ok) $candidates[]=['slots'=>$slots,'teacher'=>$teacher,'room'=>$room];
                }
            }
            if(!$candidates) return null;
            $pick=$candidates[array_rand($candidates)]; $group=bin2hex(random_bytes(8)); $t=(int)$pick['teacher']['teacher_id'];
            foreach($pick['slots'] as $slot) {
                $d=(int)$slot['day']['id']; $p=(int)$slot['period']['id']; $rid=$pick['room']['id'];
                $occupiedClass[$task['stream_id'].':'.$d.':'.$p]=true; $occupiedTeacher[$t.':'.$d.':'.$p]=true;
                if($rid!==null) $occupiedRoom[$rid.':'.$d.':'.$p]=true;
                $placed[]=['stream_id'=>$task['stream_id'],'subject_id'=>$task['subject_id'],'teacher_id'=>$t,'room_id'=>$rid,'day_id'=>$d,'period_id'=>$p,'group_key'=>$task['length']===2?$group:null];
                $teacherDay[$t.':'.$d]=($teacherDay[$t.':'.$d]??0)+1; $teacherWeek[$t]=($teacherWeek[$t]??0)+1;
            }
        }
        return $placed;
    }

    private function all(string $sql, array $params): array { $s=$this->db->prepare($sql); $s->execute($params); return $s->fetchAll(PDO::FETCH_ASSOC); }
}
