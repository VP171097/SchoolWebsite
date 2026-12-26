<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('attendance.mark');
$me = staff_user(); $uid = (int)$me['id']; $today = att_today(); $self = 'attendance.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($self, '', 'This page expired. Try again.');
    $act = $_POST['action'] ?? '';
    if ($act === 'absent') {
        $d = (string)($_POST['date'] ?? $today);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d < $today || $d > date('Y-m-d', strtotime('+14 days'))) admin_redirect($self, '', 'Choose a date from today to two weeks ahead.');
        db()->prepare('INSERT OR IGNORE INTO teacher_absences(staff_id, on_date, reason, marked_by, created_at) VALUES (?,?,?,?,?)')->execute([$uid, $d, mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 120) ?: null, 'staff:' . $uid, now_utc()]);
        audit('staff:' . $uid, 'teacher_absent', 'staff', $uid, $d);
        admin_redirect($self, 'Marked absent for ' . fmt_date($d) . '. Your classes are now open for another teacher to cover.');
    }
    if ($act === 'undo_absent') {
        $d = (string)($_POST['date'] ?? '');
        $covered = one("SELECT 1 FROM teacher_assignments WHERE kind = 'substitute' AND status = 'active' AND covers_staff_id = ? AND starts_on = ?", [$uid, $d]);
        if ($covered) admin_redirect($self, '', 'A teacher has already claimed your class for that day. Ask the office to change it.');
        db()->prepare('DELETE FROM teacher_absences WHERE staff_id = ? AND on_date = ? AND on_date >= ?')->execute([$uid, $d, $today]);
        admin_redirect($self, 'Absence removed.');
    }
    if ($act === 'claim') {
        $err = claim_cover($uid, (string)$_POST['class'], (string)$_POST['section'], (string)$_POST['date']);
        admin_redirect($self, $err ? '' : 'You are covering ' . $_POST['class'] . '-' . $_POST['section'] . ' on ' . fmt_date((string)$_POST['date']) . '. It is now in My classes.', (string)$err);
    }
    admin_redirect($self);
}

admin_open('My classes', 'myclasses', 'attendance.mark');
admin_flash();
$mine = my_assignments($uid, $today);
$absentToday = teacher_absent($uid, $today);
$upcoming = all('SELECT on_date, reason FROM teacher_absences WHERE staff_id = ? AND on_date >= ? ORDER BY on_date', [$uid, $today]);
$classTeach = all("SELECT * FROM teacher_assignments WHERE staff_id = ? AND kind = 'class_teacher' AND status = 'active' AND ends_on >= ? ORDER BY starts_on", [$uid, $today]);
$tok = csrf_token();
?>
<?php $periodsToday = tt_today_for_teacher((string)cfg('portal.academic_year'), $uid, $today); ?>
<?php $hToday = holiday_on($today); if ($hToday): ?><p class="alert info"><strong>Holiday today:</strong> <?= e($hToday['name']) ?>. No classes or attendance.</p><?php elseif ($periodsToday): ?><div class="card"><h3 style="margin-top:0">Your periods today</h3><div class="row"><?php foreach ($periodsToday as $p): ?><span class="badge b-blue" style="font-size:13px">Period <?= (int)$p['period_no'] ?> (<?= e(tt_time($p['starts'])) ?>) · <?= e($p['class_name'] . '-' . $p['section']) ?> · <?= e($p['subject']) ?></span><?php endforeach; ?></div><p class="mute" style="margin:8px 0 0"><a href="timetable.php">See my full week</a></p></div><?php endif; ?>
<p class="mute"><?= e(date('l, j F Y')) ?>. You can only open the classes assigned to you, and only for the dates they are assigned.</p>

<?php if (!att_is_school_day($today)): ?><p class="alert info">The school is closed today (<?= e(closed_reason($today)) ?>). Attendance opens on the next school day.</p><?php endif; ?>

<h2>Your classes today</h2>
<?php if (!$mine): ?>
  <div class="card"><?php if ($absentToday): ?>You are marked absent today, so your classes are open for cover. Rest well.<?php elseif ($classTeach): ?>You have no class today.<?php else: ?>You have no class assigned right now. Ask the office administrator to add you to the teacher roster, or cover a class below.<?php endif; ?></div>
<?php endif; ?>
<div class="grid">
<?php foreach ($mine as $a): $reg = register_for($a['class_name'], $a['section'], $today); $n = count(class_roster($a['class_name'], $a['section'], $a['academic_year'])); ?>
  <div class="card">
    <h3 style="margin:0 0 4px">Class <?= e(preg_replace('/^Class /', '', $a['class_name'])) ?>-<?= e($a['section']) ?> <span class="badge <?= $a['kind'] === 'substitute' ? 'b-sun' : 'b-blue' ?>"><?= $a['kind'] === 'substitute' ? 'Covering' : 'Class teacher' ?></span></h3>
    <p class="mute" style="margin:0 0 10px"><?= $n ?> students<?php if ($a['kind'] === 'substitute'): ?> · covering <?= e($a['covers_name']) ?>, <?= $a['starts_on'] === $a['ends_on'] ? 'today only' : e(fmt_date($a['starts_on'])) . ' to ' . e(fmt_date($a['ends_on'])) ?><?php else: ?> · yours from <?= e(fmt_date($a['starts_on'])) ?> to <?= e(fmt_date($a['ends_on'])) ?><?php endif; ?></p>
    <?php if ($reg): $c = one("SELECT SUM(status='present') p, SUM(status='absent') a, SUM(status='late') l FROM attendance WHERE on_date = ? AND student_id IN (SELECT student_id FROM class_enrollments WHERE class_name = ? AND section = ? AND academic_year = ?)", [$today, $a['class_name'], $a['section'], $a['academic_year']]); ?>
      <p><span class="badge b-green">Marked</span> <?= e(ist($reg['submitted_at'], 'g:i a')) ?> by <?= e($reg['by_name']) ?>: <?= (int)$c['p'] ?> present, <?= (int)$c['a'] ?> absent, <?= (int)$c['l'] ?> late</p>
    <?php else: ?><p><span class="badge b-sun">Not marked yet</span></p><?php endif; ?>
    <?php if (att_is_school_day($today)): ?><a class="btn" href="attendance-mark.php?class=<?= urlencode($a['class_name']) ?>&section=<?= urlencode($a['section']) ?>&date=<?= $today ?>"><?= $reg ? 'Edit attendance' : 'Mark attendance' ?></a><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<h2>Classes that need a teacher</h2>
<?php $anyCover = false; foreach ([$today, date('Y-m-d', strtotime('+1 day')), date('Y-m-d', strtotime('+2 days'))] as $d): if (!att_is_school_day($d)) continue; foreach (cover_needed($d) as $c): if ((int)$c['staff_id'] === $uid || teacher_absent($uid, $d)) continue; $anyCover = true; ?>
  <div class="card row" style="justify-content:space-between">
    <div><strong>Class <?= e(preg_replace('/^Class /', '', $c['class_name'])) ?>-<?= e($c['section']) ?></strong> on <?= $d === $today ? 'today' : e(fmt_date($d)) ?><br><span class="mute"><?= e($c['teacher_name']) ?> is absent<?= $c['reason'] ? ' (' . e($c['reason']) . ')' : '' ?>. Nobody is covering yet.</span></div>
    <form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="claim"><input type="hidden" name="class" value="<?= e($c['class_name']) ?>"><input type="hidden" name="section" value="<?= e($c['section']) ?>"><input type="hidden" name="date" value="<?= e($d) ?>">
      <button onclick="return confirm('Take this class for <?= $d === $today ? 'today' : e(fmt_date($d)) ?> only?')">Claim this class</button></form></div>
<?php endforeach; endforeach; if (!$anyCover): ?><div class="card mute">No class needs cover right now. If a colleague is absent, their class appears here and you can claim it.</div><?php endif; ?>

<h2>Your own absence</h2>
<div class="card">
  <?php foreach ($upcoming as $u): ?><form method="post" class="row" style="margin-bottom:8px"><span><span class="badge b-red">Absent</span> <?= $u['on_date'] === $today ? 'today' : e(fmt_date($u['on_date'])) ?><?= $u['reason'] ? ' · ' . e($u['reason']) : '' ?></span>
    <input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="undo_absent"><input type="hidden" name="date" value="<?= e($u['on_date']) ?>"><button class="alt">I can come in after all</button></form><?php endforeach; ?>
  <form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="absent">
    <label>Date <input type="date" name="date" value="<?= $today ?>" min="<?= $today ?>" max="<?= date('Y-m-d', strtotime('+14 days')) ?>"></label>
    <input name="reason" placeholder="Reason (optional)" size="26"><button class="alt">I will be absent</button></form>
  <p class="mute" style="margin-bottom:0">This opens your class for another teacher to claim. They can then mark attendance for that day only.</p>
</div>
<?php admin_close();
