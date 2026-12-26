<?php
declare(strict_types=1);
/** Timetable: periods, weekly slots per class, clash checks. */
const TT_DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];

function tt_periods(): array { return all('SELECT * FROM timetable_periods ORDER BY period_no'); }
function tt_time(string $t): string { return date('g:i', strtotime($t)); }

/** @return array<int,array<int,array>> [day][period] => slot row for one class */
function tt_class_grid(string $year, string $class, string $section): array {
    $g = [];
    foreach (all('SELECT t.*, u.name AS teacher FROM timetable_slots t JOIN staff_users u ON u.id = t.staff_id WHERE t.academic_year = ? AND t.class_name = ? AND t.section = ?', [$year, $class, $section]) as $r) $g[(int)$r['day_no']][(int)$r['period_no']] = $r;
    return $g;
}
/** @return array<int,array<int,array>> [day][period] => slot row for one teacher */
function tt_teacher_grid(string $year, int $staffId): array {
    $g = [];
    foreach (all('SELECT * FROM timetable_slots WHERE academic_year = ? AND staff_id = ?', [$year, $staffId]) as $r) $g[(int)$r['day_no']][(int)$r['period_no']] = $r;
    return $g;
}
/** Where each teacher is already teaching, so a cell can warn before a clash: [day][period][staffId] => "4-A" */
function tt_busy_elsewhere(string $year, string $class, string $section): array {
    $b = [];
    foreach (all('SELECT day_no, period_no, staff_id, class_name, section FROM timetable_slots WHERE academic_year = ? AND NOT (class_name = ? AND section = ?)', [$year, $class, $section]) as $r)
        $b[(int)$r['day_no']][(int)$r['period_no']][(int)$r['staff_id']] = $r['class_name'] . '-' . $r['section'];
    return $b;
}
function tt_today_for_teacher(string $year, int $staffId, string $date): array {
    $dow = (int)date('N', strtotime($date)); if ($dow > 6) return [];
    return all('SELECT t.*, p.starts, p.ends FROM timetable_slots t JOIN timetable_periods p ON p.period_no = t.period_no WHERE t.academic_year = ? AND t.staff_id = ? AND t.day_no = ? ORDER BY t.period_no', [$year, $staffId, $dow]);
}

/**
 * Replaces one class's weekly timetable. $cells[day][period] = ['staff' => id, 'subject' => text]; an empty staff means a free period.
 * Nothing is saved unless every cell is valid and no teacher is booked twice at the same time.
 * @return array{ok:bool, errors:string[], count?:int}
 */
function tt_save_class(string $year, string $class, string $section, array $cells, string $actor): array {
    $periods = array_column(tt_periods(), 'period_no'); $periods = array_map('intval', $periods);
    $errors = []; $rows = [];
    foreach ($cells as $day => $byPeriod) {
        $day = (int)$day; if (!isset(TT_DAYS[$day]) || !is_array($byPeriod)) continue;
        foreach ($byPeriod as $per => $c) {
            $per = (int)$per; $sid = (int)($c['staff'] ?? 0); $sub = trim((string)($c['subject'] ?? ''));
            if (!in_array($per, $periods, true)) continue;
            if ($sid === 0 && $sub === '') continue;
            $where = TT_DAYS[$day] . ' period ' . $per;
            if ($sid === 0) { $errors[] = "$where: choose a teacher for $sub."; continue; }
            if (mb_strlen($sub) < 2 || mb_strlen($sub) > 40) { $errors[] = "$where: enter the subject (2 to 40 letters)."; continue; }
            $t = one("SELECT id, name FROM staff_users WHERE id = ? AND role = 'teacher' AND active = 1", [$sid]);
            if (!$t) { $errors[] = "$where: that teacher is not available."; continue; }
            $clash = one('SELECT class_name, section FROM timetable_slots WHERE academic_year = ? AND staff_id = ? AND day_no = ? AND period_no = ? AND NOT (class_name = ? AND section = ?)', [$year, $sid, $day, $per, $class, $section]);
            if ($clash) { $errors[] = "$where: {$t['name']} is already teaching {$clash['class_name']}-{$clash['section']} at that time."; continue; }
            $rows[] = [$day, $per, $sub, $sid];
        }
    }
    if ($errors) return ['ok' => false, 'errors' => $errors];
    tx(function () use ($year, $class, $section, $rows, $actor) {
        db()->prepare('DELETE FROM timetable_slots WHERE academic_year = ? AND class_name = ? AND section = ?')->execute([$year, $class, $section]);
        $ins = db()->prepare('INSERT INTO timetable_slots(academic_year, class_name, section, day_no, period_no, subject, staff_id, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ($rows as [$d, $p, $sub, $sid]) $ins->execute([$year, $class, $section, $d, $p, $sub, $sid, $actor, now_utc()]);
    });
    audit($actor, 'timetable_saved', 'class', "$class-$section", count($rows) . ' periods');
    return ['ok' => true, 'errors' => [], 'count' => count($rows)];
}
