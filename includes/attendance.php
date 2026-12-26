<?php
declare(strict_types=1);
require_once __DIR__ . '/holidays.php';
/**
 * Attendance runs on teacher rosters:
 *  - a class teacher holds a class for a date range (teacher_assignments);
 *  - only the teacher holding a class on a date can open its student list and mark it;
 *  - a teacher who will be absent is recorded in teacher_absences, which opens their class for cover;
 *  - another teacher claims the class for that date (a substitute assignment) and can then mark it.
 */
const ATT_STATUS = ['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late'];

function att_today(): string { return date('Y-m-d'); }
function att_is_school_day(string $d): bool { return closed_reason($d) === ''; }
function att_class_order(string $c): int { $i = array_search($c, class_options(), true); return $i === false ? 99 : (int)$i; }

function teacher_absent(int $staffId, string $date): bool {
    return (bool)one('SELECT 1 FROM teacher_absences WHERE staff_id = ? AND on_date = ?', [$staffId, $date]);
}

/** Classes this teacher holds on a date. A class teacher who is marked absent that day holds nothing. */
function my_assignments(int $staffId, string $date): array {
    $rows = all("SELECT a.*, c.name AS covers_name FROM teacher_assignments a LEFT JOIN staff_users c ON c.id = a.covers_staff_id
                 WHERE a.staff_id = ? AND a.status = 'active' AND a.starts_on <= ? AND a.ends_on >= ?", [$staffId, $date, $date]);
    if (teacher_absent($staffId, $date)) $rows = array_values(array_filter($rows, fn($r) => $r['kind'] === 'substitute'));
    usort($rows, fn($x, $y) => [att_class_order($x['class_name']), $x['section']] <=> [att_class_order($y['class_name']), $y['section']]);
    return $rows;
}

function assignment_for(int $staffId, string $class, string $section, string $date): ?array {
    foreach (my_assignments($staffId, $date) as $a) if ($a['class_name'] === $class && $a['section'] === $section) return $a;
    return null;
}

function class_roster(string $class, string $section, string $year): array {
    return all("SELECT s.id, s.name, s.enrollment_no, ce.roll_no FROM class_enrollments ce JOIN students s ON s.id = ce.student_id
                WHERE ce.academic_year = ? AND ce.class_name = ? AND ce.section = ? AND s.status = 'active' ORDER BY ce.roll_no", [$year, $class, $section]);
}

function register_for(string $class, string $section, string $date): ?array {
    return one('SELECT r.*, u.name AS by_name FROM attendance_registers r JOIN staff_users u ON u.id = r.marked_by WHERE r.class_name = ? AND r.section = ? AND r.on_date = ?', [$class, $section, $date]);
}

/** Saves a whole class register. $marks is student_id => present|absent|late; anyone missing counts as present. */
function save_register(int $staffId, array $asg, string $date, array $marks): array {
    $year = (string)$asg['academic_year']; $now = now_utc(); $tally = ['present' => 0, 'absent' => 0, 'late' => 0]; $newlyAbsent = [];
    tx(function () use ($staffId, $asg, $date, $marks, $year, $now, &$tally, &$newlyAbsent) {
        foreach (class_roster($asg['class_name'], $asg['section'], $year) as $s) {
            $st = $marks[$s['id']] ?? 'present'; if (!isset(ATT_STATUS[$st])) $st = 'present';
            $prev = one('SELECT status FROM attendance WHERE student_id = ? AND on_date = ?', [$s['id'], $date]);
            db()->prepare('INSERT INTO attendance(student_id, on_date, status, marked_by, assignment_id, marked_at) VALUES (?,?,?,?,?,?)
                           ON CONFLICT(student_id, on_date) DO UPDATE SET status = excluded.status, marked_by = excluded.marked_by, assignment_id = excluded.assignment_id, marked_at = excluded.marked_at')
                ->execute([$s['id'], $date, $st, $staffId, $asg['id'], $now]);
            $tally[$st]++;
            if ($st === 'absent' && (!$prev || $prev['status'] !== 'absent')) $newlyAbsent[] = $s;
        }
        db()->prepare('INSERT INTO attendance_registers(academic_year, class_name, section, on_date, marked_by, assignment_id, submitted_at) VALUES (?,?,?,?,?,?,?)
                       ON CONFLICT(class_name, section, on_date) DO UPDATE SET marked_by = excluded.marked_by, assignment_id = excluded.assignment_id, submitted_at = excluded.submitted_at')
            ->execute([$year, $asg['class_name'], $asg['section'], $date, $staffId, $asg['id'], $now]);
        audit('staff:' . $staffId, 'attendance_saved', 'class', $asg['class_name'] . '-' . $asg['section'], $date . ' present ' . $tally['present'] . ' absent ' . $tally['absent'] . ' late ' . $tally['late']);
    });
    foreach ($newlyAbsent as $s) {   // tell the parent, once, when a child is first marked absent
        $g = one('SELECT g.mobile FROM students s JOIN guardians g ON g.id = s.guardian_id WHERE s.id = ?', [$s['id']]);
        if ($g) send_sms($g['mobile'], $s['name'] . ' was marked absent today (' . fmt_date($date) . ') at ' . cfg('school.name') . '. If this is a mistake, please call the school office.');
    }
    return $tally;
}

/** Classes whose teacher is absent on $date and that nobody has claimed yet. */
function cover_needed(string $date): array {
    $rows = all("SELECT a.*, t.name AS teacher_name, ab.reason FROM teacher_assignments a
                 JOIN teacher_absences ab ON ab.staff_id = a.staff_id AND ab.on_date = ? JOIN staff_users t ON t.id = a.staff_id
                 WHERE a.kind = 'class_teacher' AND a.status = 'active' AND a.starts_on <= ? AND a.ends_on >= ?
                   AND NOT EXISTS (SELECT 1 FROM teacher_assignments s WHERE s.kind = 'substitute' AND s.status = 'active'
                                   AND s.class_name = a.class_name AND s.section = a.section AND s.starts_on = ?)", [$date, $date, $date, $date]);
    usort($rows, fn($x, $y) => [att_class_order($x['class_name']), $x['section']] <=> [att_class_order($y['class_name']), $y['section']]);
    return $rows;
}

/** A teacher takes over an uncovered class for one day. Returns null on success or an error message. */
function claim_cover(int $staffId, string $class, string $section, string $date): ?string {
    if ($date < att_today() || $date > date('Y-m-d', strtotime('+14 days'))) return 'You can only cover a class for today or the next two weeks.';
    if (!att_is_school_day($date)) return 'The school is closed on that day (' . closed_reason($date) . ').';
    if (teacher_absent($staffId, $date)) return 'You are marked absent on that day.';
    $need = null; foreach (cover_needed($date) as $r) if ($r['class_name'] === $class && $r['section'] === $section) $need = $r;
    if (!$need) return 'This class no longer needs cover. Someone may have claimed it already.';
    if ((int)$need['staff_id'] === $staffId) return 'You cannot cover your own class.';
    try {
        db()->prepare("INSERT INTO teacher_assignments(staff_id, academic_year, class_name, section, kind, covers_staff_id, starts_on, ends_on, created_by, created_at) VALUES (?,?,?,?, 'substitute', ?,?,?,?,?)")
            ->execute([$staffId, $need['academic_year'], $class, $section, $need['staff_id'], $date, $date, 'staff:' . $staffId, now_utc()]);
    } catch (PDOException $e) { return 'Someone else claimed this class just now.'; }
    audit('staff:' . $staffId, 'cover_claimed', 'class', "$class-$section", $date . ' for staff ' . $need['staff_id']);
    return null;
}

/** Attendance summary for a parent's view. */
function attendance_summary(int $studentId, string $year): array {
    $from = ($y = year_start($year)) . '-04-01';
    $r = all("SELECT status, COUNT(*) c FROM attendance WHERE student_id = ? AND on_date >= ? GROUP BY status", [$studentId, $from]);
    $c = array_column($r, 'c', 'status'); $total = array_sum($c); $came = (int)($c['present'] ?? 0) + (int)($c['late'] ?? 0);
    $recent = all("SELECT a.on_date, a.status, u.name AS by_name FROM attendance a JOIN staff_users u ON u.id = a.marked_by WHERE a.student_id = ? ORDER BY a.on_date DESC LIMIT 7", [$studentId]);
    return ['days' => $total, 'came' => $came, 'absent' => (int)($c['absent'] ?? 0), 'late' => (int)($c['late'] ?? 0), 'pct' => $total ? (int)round($came / $total * 100) : null, 'recent' => array_reverse($recent)];
}
