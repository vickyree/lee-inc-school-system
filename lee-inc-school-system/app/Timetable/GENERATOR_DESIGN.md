# Lee Inc. Timetable Generator — Design v1

## Scope
Supports one school with Primary (Grades 1–6) and Junior Secondary (Grades 7–9), multiple streams, shared teachers and shared specialist rooms.

## Required input
- School days and ordered periods; break/lunch periods are not schedulable lessons.
- Streams/classes and their subject weekly lesson requirements.
- Teaching assignments linking each stream + subject to one or more eligible teachers.
- Teacher availability, daily/weekly limits.
- Rooms and subject room-type requirements.
- Optional blocked/preferred stream slots and preferred double lessons.

## Hard constraints (never violated)
1. A stream has at most one lesson in a slot.
2. A teacher has at most one lesson in a slot.
3. A room has at most one lesson in a slot.
4. Teacher is qualified/assigned to the stream-subject combination.
5. Teacher is available in the slot and daily/weekly limits are respected.
6. A required specialist room is available and of an allowed type.
7. Every requested weekly lesson is scheduled exactly once (a double consumes two adjacent lesson periods).
8. Break, lunch, assembly and other non-lesson periods cannot receive ordinary lessons.

## Soft constraints (optimize, do not invalidate)
- Spread the same subject across different days.
- Avoid too many demanding subjects consecutively.
- Respect preferred double lessons and preferred slots.
- Balance teacher loads across days.
- Avoid excessive gaps in teacher timetables.

## Generation strategy
Use constraint-first scheduling, not naive first-fit greedy:
1. Expand weekly requirements into individual lesson tasks, pairing required doubles.
2. Build candidate placements for each task using eligible teachers, rooms and slots.
3. Schedule the most constrained tasks first (fewest valid placements; specialist room and double lessons first).
4. For each candidate, check all hard constraints and calculate a soft-constraint penalty.
5. Choose the lowest-penalty candidate; backtrack when a later task becomes impossible.
6. Stop at a configured search/time limit and return a diagnostic report if no complete solution is found.
7. Validate the final timetable independently before saving it as a draft.

## Failure report
Never silently omit lessons. Report each unscheduled task with likely causes, e.g. no teacher assignment, teacher unavailable, no suitable room, insufficient periods, teacher daily limit, or competing class/teacher demand.

## Save and publish workflow
- Generate into a draft timetable version.
- Run independent validation and display warnings/errors.
- Allow authorized timetable administrators to make manual edits; revalidate after each edit.
- Publish only when there are zero hard-constraint violations. Preserve published versions; edits create a new draft/version.

## Views
- Class/stream: day × period, showing subject, teacher and room.
- Teacher: day × period, showing stream, subject and room.
- Room: day × period, showing stream and subject.
- Master: all streams, filterable by grade/section; provide a print-friendly layout.

## Important implementation note
The current base schema stores teacher-subject eligibility but does not specify which teacher teaches a subject in a particular stream. Migration `001_timetable_engine.sql` adds `teaching_assignments` for that essential relationship, plus room-type and scheduling-rule tables.
