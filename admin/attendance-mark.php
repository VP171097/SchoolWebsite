<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('attendance.mark');
$uid = (int)staff_user()['id']; $today = att_today();
$class = (string)($_GET['class'] ?? $_POST['class'] ?? ''); $section = (string)($_GET['section'] ?? $_POST['section'] ?? ''); $date = (string)($_GET['date'] ?? $_POST['date'] ?? $today);
$asg = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? assignment_for($uid, $class, $section, $date) : null;
$problem = '';
if (!$asg) $problem = 'This class is not assigned to you for ' . (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? fmt_date($date) : 'that date') . '.';
elseif ($date > $today) $problem = 'You cannot mark attendance for a future date.';
elseif ($date < date('Y-m-d', strtotime('-2 days'))) $problem = 'Attendance can only be corrected within two days.';
elseif (!att_is_school_day($date)) $problem = 'The school is closed on that day (' . closed_reason($date) . ').';
if ($problem) { http_response_code(403); admin_open('Attendance', 'myclasses', 'attendance.mark'); echo '<p class="alert bad">' . e($problem) . '</p><p><a class="btn alt" href="attendance.php">Back to my classes</a></p>'; admin_close(); exit; }

$roster = class_roster($class, $section, $asg['academic_year']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect("attendance-mark.php?class=" . urlencode($class) . "&section=" . urlencode($section) . "&date=$date", '', 'This page expired. Try again.');
    $t = save_register($uid, $asg, $date, array_map('strval', (array)($_POST['s'] ?? [])));
    admin_redirect('attendance.php', "Saved for $class-$section: {$t['present']} present, {$t['absent']} absent, {$t['late']} late.");
}
$prev = array_column(all('SELECT student_id, status FROM attendance WHERE on_date = ?', [$date]), 'status', 'student_id');
$reg = register_for($class, $section, $date); $tok = csrf_token();
admin_open('Mark attendance', 'myclasses', 'attendance.mark');
?>
<p><a class="btn alt" href="attendance.php">&larr; My classes</a></p>
<div class="card"><strong>Class <?= e(preg_replace('/^Class /', '', $class)) ?>-<?= e($section) ?></strong> · <?= e(date('l, j F Y', strtotime($date))) ?> · <?= count($roster) ?> students
  <?php if ($asg['kind'] === 'substitute'): ?><br><span class="badge b-sun">Covering for <?= e($asg['covers_name']) ?></span> only for <?= e(fmt_date($asg['starts_on'])) ?><?php else: ?><br><span class="mute">Yours from <?= e(fmt_date($asg['starts_on'])) ?> to <?= e(fmt_date($asg['ends_on'])) ?></span><?php endif; ?>
  <?php if ($reg): ?><br><span class="mute">Last saved <?= e(ist($reg['submitted_at'], 'g:i a')) ?> by <?= e($reg['by_name']) ?>. Saving again replaces it.</span><?php endif; ?></div>
<?php if (!$roster): ?><p class="alert info">No students are enrolled in this class yet.</p><?php else: ?>
<form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="class" value="<?= e($class) ?>"><input type="hidden" name="section" value="<?= e($section) ?>"><input type="hidden" name="date" value="<?= e($date) ?>">
  <div class="row" style="margin-bottom:10px"><button type="button" class="alt" onclick="document.querySelectorAll('input[value=present]').forEach(r=>r.checked=true)">Mark everyone present</button><span class="mute">Tick only the children who are absent or late, then save.</span></div>
  <div class="wrap"><table><thead><tr><th>Roll</th><th>Student</th><th>Present</th><th>Absent</th><th>Late</th></tr></thead><tbody>
  <?php foreach ($roster as $s): $cur = $prev[$s['id']] ?? 'present'; ?><tr><td><?= (int)$s['roll_no'] ?></td><td><?= e($s['name']) ?> <small class="mute"><?= e($s['enrollment_no']) ?></small></td>
    <?php foreach (ATT_STATUS as $k => $l): ?><td><label style="display:block;padding:4px 10px"><input type="radio" name="s[<?= (int)$s['id'] ?>]" value="<?= $k ?>"<?= $cur === $k ? ' checked' : '' ?> aria-label="<?= e($l . ', ' . $s['name']) ?>"></label></td><?php endforeach; ?></tr><?php endforeach; ?>
  </tbody></table></div>
  <p><button>Save attendance</button> <span class="mute">Parents of absent children get an SMS.</span></p></form><?php endif; ?>
<?php admin_close();
