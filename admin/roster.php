<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('roster.manage');
$year = (string)cfg('portal.academic_year'); $today = att_today(); $tok = csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect('roster.php', '', 'This page expired. Try again.');
    $act = $_POST['action'] ?? ''; $valid = fn($d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d);
    try {
        if ($act === 'assign') {
            $t = one("SELECT id, name FROM staff_users WHERE id = ? AND role = 'teacher' AND active = 1", [(int)($_POST['staff_id'] ?? 0)]);
            $class = (string)($_POST['class'] ?? ''); $sec = (string)($_POST['section'] ?? ''); $from = (string)($_POST['from'] ?? ''); $to = (string)($_POST['to'] ?? '');
            if (!$t) throw new RuntimeException('Choose a teacher.');
            if (!in_array($class, class_options(), true) || !in_array($sec, (array)cfg('portal.sections'), true)) throw new RuntimeException('Choose a class and section.');
            if (!$valid($from) || !$valid($to) || $to < $from) throw new RuntimeException('Enter a start date and an end date that is not before it.');
            $clash = one("SELECT u.name FROM teacher_assignments a JOIN staff_users u ON u.id = a.staff_id WHERE a.kind = 'class_teacher' AND a.status = 'active' AND a.class_name = ? AND a.section = ? AND a.starts_on <= ? AND a.ends_on >= ?", [$class, $sec, $to, $from]);
            if ($clash) throw new RuntimeException("$class-$sec already has a class teacher ({$clash['name']}) for some of those dates. End that assignment first.");
            db()->prepare("INSERT INTO teacher_assignments(staff_id, academic_year, class_name, section, kind, starts_on, ends_on, created_by, created_at) VALUES (?,?,?,?, 'class_teacher', ?,?,?,?)")->execute([$t['id'], $year, $class, $sec, $from, $to, staff_actor(), now_utc()]);
            audit(staff_actor(), 'assignment_created', 'class', "$class-$sec", "{$t['name']} $from to $to");
            admin_redirect('roster.php', "{$t['name']} is now the class teacher of $class-$sec from " . fmt_date($from) . ' to ' . fmt_date($to) . '.');
        }
        if ($act === 'end') {
            $a = one("SELECT * FROM teacher_assignments WHERE id = ? AND status = 'active'", [(int)($_POST['id'] ?? 0)]);
            if (!$a) throw new RuntimeException('Assignment not found.');
            if ($a['starts_on'] >= $today) db()->prepare("UPDATE teacher_assignments SET status = 'cancelled' WHERE id = ?")->execute([$a['id']]);
            else db()->prepare('UPDATE teacher_assignments SET ends_on = ? WHERE id = ?')->execute([date('Y-m-d', strtotime('-1 day')), $a['id']]);
            audit(staff_actor(), 'assignment_ended', 'class', $a['class_name'] . '-' . $a['section'], 'assignment ' . $a['id']);
            admin_redirect('roster.php', 'Assignment ended. The teacher no longer sees that class.');
        }
        if ($act === 'absent') {
            $t = one("SELECT id, name FROM staff_users WHERE id = ? AND role = 'teacher'", [(int)($_POST['staff_id'] ?? 0)]); $d = (string)($_POST['date'] ?? '');
            if (!$t || !$valid($d)) throw new RuntimeException('Choose a teacher and a date.');
            db()->prepare('INSERT OR IGNORE INTO teacher_absences(staff_id, on_date, reason, marked_by, created_at) VALUES (?,?,?,?,?)')->execute([$t['id'], $d, mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 120) ?: null, staff_actor(), now_utc()]);
            audit(staff_actor(), 'teacher_absent', 'staff', $t['id'], $d);
            admin_redirect('roster.php', "{$t['name']} is marked absent on " . fmt_date($d) . '. Their class is open for cover.');
        }
        if ($act === 'unabsent') { db()->prepare('DELETE FROM teacher_absences WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]); admin_redirect('roster.php', 'Absence removed.'); }
        if ($act === 'cancel_cover') {
            db()->prepare("UPDATE teacher_assignments SET status = 'cancelled' WHERE id = ? AND kind = 'substitute'")->execute([(int)($_POST['id'] ?? 0)]);
            audit(staff_actor(), 'cover_cancelled', 'assignment', (int)($_POST['id'] ?? 0));
            admin_redirect('roster.php', 'Cover cancelled. The class is open to claim again.');
        }
    } catch (RuntimeException $e) { admin_redirect('roster.php', '', $e->getMessage()); }
}
$teachers = all("SELECT id, name FROM staff_users WHERE role = 'teacher' AND active = 1 ORDER BY name");
$main = all("SELECT a.*, u.name FROM teacher_assignments a JOIN staff_users u ON u.id = a.staff_id WHERE a.kind = 'class_teacher' AND a.status = 'active' AND a.ends_on >= ? ORDER BY a.class_name, a.section, a.starts_on", [$today]);
usort($main, fn($x, $y) => [att_class_order($x['class_name']), $x['section']] <=> [att_class_order($y['class_name']), $y['section']]);
$subs = all("SELECT a.*, u.name, c.name AS covers FROM teacher_assignments a JOIN staff_users u ON u.id = a.staff_id LEFT JOIN staff_users c ON c.id = a.covers_staff_id WHERE a.kind = 'substitute' AND a.status = 'active' AND a.ends_on >= ? ORDER BY a.starts_on, a.class_name", [date('Y-m-d', strtotime('-3 days'))]);
$abs = all('SELECT ab.*, u.name FROM teacher_absences ab JOIN staff_users u ON u.id = ab.staff_id WHERE ab.on_date >= ? ORDER BY ab.on_date, u.name', [$today]);
$classesWithKids = array_column(all('SELECT DISTINCT class_name, section FROM class_enrollments WHERE academic_year = ?', [$year]), null);
$held = []; foreach ($main as $m) if ($m['starts_on'] <= $today) $held[$m['class_name'] . '-' . $m['section']] = true;
$unassigned = array_filter($classesWithKids, fn($c) => empty($held[$c['class_name'] . '-' . $c['section']]));
admin_open('Teacher roster', 'roster', 'roster.manage'); admin_flash();
?>
<style>.subnav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}.subnav a{padding:6px 14px;border-radius:99px;border:1px solid var(--line);background:#fff;color:var(--ink);text-decoration:none}.subnav a.on{background:var(--cobalt);color:#fff;border-color:var(--cobalt)}</style>
<div class="subnav"><a class="on" href="roster.php">Class teachers and cover</a><a href="timetable.php">Timetable (periods)</a><a href="holidays.php">Holidays</a></div>
<p class="mute">Who teaches which class, and for which dates. A teacher only sees the classes assigned to them, and only inside the dates shown.</p>
<?php if ($unassigned): ?><p class="alert info"><strong>No class teacher today:</strong> <?= e(implode(', ', array_map(fn($c) => $c['class_name'] . '-' . $c['section'], $unassigned))) ?>. Nobody can mark attendance for these until a teacher is assigned.</p><?php endif; ?>
<h2>Class teachers</h2>
<div class="wrap"><table><thead><tr><th>Class</th><th>Teacher</th><th>From</th><th>To</th><th></th></tr></thead><tbody>
<?php if (!$main): ?><tr><td colspan="5">No assignments yet. Add one below.</td></tr><?php endif; ?>
<?php foreach ($main as $m): ?><tr><td><strong><?= e($m['class_name']) ?>-<?= e($m['section']) ?></strong></td><td><?= e($m['name']) ?></td><td><?= e(fmt_date($m['starts_on'])) ?><?= $m['starts_on'] > $today ? ' <span class="badge b-sun">Upcoming</span>' : '' ?></td><td><?= e(fmt_date($m['ends_on'])) ?></td>
  <td><form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="end"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="alt" onclick="return confirm('End this assignment? The teacher will no longer be able to open this class.')">End assignment</button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<div class="card"><h3 style="margin-top:0">Assign a class teacher</h3>
  <form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="assign">
    <select name="staff_id" required><option value="">Teacher</option><?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
    <select name="class" required><option value="">Class</option><?php foreach (class_options() as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select>
    <select name="section"><?php foreach ((array)cfg('portal.sections') as $s): ?><option><?= e($s) ?></option><?php endforeach; ?></select>
    <label>From <input type="date" name="from" value="<?= $today ?>" required></label><label>To <input type="date" name="to" value="<?= (year_start($year) + 1) ?>-03-31" required></label><button>Assign</button></form>
  <?php if (!$teachers): ?><p class="mute">No teacher accounts yet. Create them under Staff with the role Teacher.</p><?php endif; ?></div>

<h2>Teacher absences and cover</h2>
<div class="grid">
  <div class="card"><h3 style="margin-top:0">Absent teachers</h3>
    <?php foreach ($abs as $a): ?><form method="post" class="row" style="margin-bottom:6px"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="unabsent"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
      <span><strong><?= e($a['name']) ?></strong> · <?= e(fmt_date($a['on_date'])) ?><?= $a['reason'] ? ' · ' . e($a['reason']) : '' ?></span><button class="alt">Remove</button></form><?php endforeach; ?>
    <?php if (!$abs): ?><p class="mute">No upcoming absences.</p><?php endif; ?>
    <form method="post" class="row" style="margin-top:10px"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="absent">
      <select name="staff_id" required><option value="">Teacher</option><?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select><input type="date" name="date" value="<?= $today ?>" required><input name="reason" placeholder="Reason" size="14"><button class="alt">Mark absent</button></form></div>
  <div class="card"><h3 style="margin-top:0">Cover arranged</h3>
    <?php foreach ($subs as $s): ?><form method="post" class="row" style="margin-bottom:6px"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="cancel_cover"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
      <span><strong><?= e($s['name']) ?></strong> covers <?= e($s['class_name']) ?>-<?= e($s['section']) ?> for <?= e($s['covers'] ?? 'a colleague') ?> on <?= e(fmt_date($s['starts_on'])) ?></span><?php if ($s['ends_on'] >= $today): ?><button class="alt">Cancel</button><?php endif; ?></form><?php endforeach; ?>
    <?php if (!$subs): ?><p class="mute">No cover claimed yet. When a teacher is absent, others see their class in My classes and claim it.</p><?php endif; ?></div>
</div>
<?php admin_close();
