<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_open('Attendance overview', 'attview', 'attendance.view');
$year = (string)cfg('portal.academic_year'); $today = att_today();
$date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date'] ?? '')) ? (string)$_GET['date'] : $today;
$classes = all('SELECT class_name, section, COUNT(*) n FROM class_enrollments WHERE academic_year = ? GROUP BY class_name, section', [$year]);
usort($classes, fn($x, $y) => [att_class_order($x['class_name']), $x['section']] <=> [att_class_order($y['class_name']), $y['section']]);
$cnt = fn($c, $s, $st) => (int)one('SELECT COUNT(*) v FROM attendance a JOIN class_enrollments ce ON ce.student_id = a.student_id AND ce.academic_year = ? WHERE a.on_date = ? AND a.status = ? AND ce.class_name = ? AND ce.section = ?', [$year, $date, $st, $c, $s])['v'];
$who = function ($c, $s) use ($date) {
  $r = one("SELECT u.name, a.kind FROM teacher_assignments a JOIN staff_users u ON u.id = a.staff_id WHERE a.status = 'active' AND a.class_name = ? AND a.section = ? AND a.starts_on <= ? AND a.ends_on >= ? ORDER BY (a.kind = 'substitute') DESC LIMIT 1", [$c, $s, $date, $date]);
  return $r ? $r['name'] . ($r['kind'] === 'substitute' ? ' (cover)' : '') : null;
};
$notMarked = 0; $rows = [];
foreach ($classes as $c) { $reg = register_for($c['class_name'], $c['section'], $date); if (!$reg && att_is_school_day($date)) $notMarked++; $rows[] = [$c, $reg]; }
?>
<form class="row" method="get" style="margin-bottom:12px"><label>Date <input type="date" name="date" value="<?= e($date) ?>" max="<?= $today ?>"></label><button class="alt">Show</button>
  <a class="btn alt" href="?date=<?= date('Y-m-d', strtotime($date . ' -1 day')) ?>">Previous day</a></form>
<?php if (!att_is_school_day($date)): ?><p class="alert info">School closed (<?= e(closed_reason($date)) ?>).</p><?php elseif ($notMarked): ?><p class="alert bad"><?= $notMarked ?> of <?= count($classes) ?> classes have no attendance for <?= e(fmt_date($date)) ?>.</p><?php else: ?><p class="alert ok">Every class has attendance for <?= e(fmt_date($date)) ?>.</p><?php endif; ?>
<div class="wrap"><table><thead><tr><th>Class</th><th>Teacher today</th><th>Register</th><th>Present</th><th>Absent</th><th>Late</th><th>Absent students</th></tr></thead><tbody>
<?php foreach ($rows as [$c, $reg]): $abs = $reg ? all("SELECT s.name FROM attendance a JOIN students s ON s.id = a.student_id JOIN class_enrollments ce ON ce.student_id = s.id AND ce.academic_year = ? WHERE a.on_date = ? AND a.status = 'absent' AND ce.class_name = ? AND ce.section = ? ORDER BY ce.roll_no", [$year, $date, $c['class_name'], $c['section']]) : []; $t = $who($c['class_name'], $c['section']); ?>
  <tr><td><strong><?= e($c['class_name']) ?>-<?= e($c['section']) ?></strong> <small class="mute"><?= (int)$c['n'] ?> students</small></td>
  <td><?= $t ? e($t) : '<span class="badge b-red">No teacher</span>' ?></td>
  <td><?= $reg ? '<span class="badge b-green">Marked ' . e(ist($reg['submitted_at'], 'g:i a')) . '</span><br><small class="mute">by ' . e($reg['by_name']) . '</small>' : (att_is_school_day($date) ? '<span class="badge b-sun">Not marked</span>' : '') ?></td>
  <td><?= $reg ? $cnt($c['class_name'], $c['section'], 'present') : '' ?></td><td><?= $reg ? $cnt($c['class_name'], $c['section'], 'absent') : '' ?></td><td><?= $reg ? $cnt($c['class_name'], $c['section'], 'late') : '' ?></td>
  <td><?= e(implode(', ', array_column($abs, 'name'))) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_close();
