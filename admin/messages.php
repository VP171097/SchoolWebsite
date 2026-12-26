<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('messages.send');
$me = staff_user(); $uid = (int)$me['id']; $isTeacher = $me['role'] === 'teacher'; $year = (string)cfg('portal.academic_year'); $self = 'messages.php';
$scope = $isTeacher ? msg_teacher_scope($uid) : null;
$sections = (array)cfg('portal.sections');
$studentsAll = all("SELECT s.id, s.name, s.enrollment_no, ce.class_name, ce.section FROM students s JOIN class_enrollments ce ON ce.student_id = s.id AND ce.academic_year = ? WHERE s.status = 'active' ORDER BY ce.class_name, ce.section, s.name", [$year]);
if ($scope !== null) $studentsAll = array_values(array_filter($studentsAll, fn($s) => in_array([$s['class_name'], $s['section']], $scope, true)));
$classChoices = $scope !== null ? array_values(array_unique(array_column($scope, 0))) : class_options();

/** Reads and checks the compose form. Returns [draft, error]. */
function msg_read_form(?array $scope, array $studentsAll): array {
    $aud = (string)($_POST['audience'] ?? ''); $class = (string)($_POST['class'] ?? ''); $sec = (string)($_POST['section'] ?? ''); $stu = 0;
    $subject = trim((string)($_POST['subject'] ?? '')); $body = trim((string)($_POST['body'] ?? '')); $onlyDue = !empty($_POST['only_due']) && $scope === null;
    $channels = array_values(array_intersect((array)($_POST['channels'] ?? []), ['whatsapp', 'email', 'sms']));
    if (!in_array($aud, ['school', 'class', 'section', 'student'], true)) return [null, 'Choose who should get the message.'];
    if ($aud === 'school' && $scope !== null) return [null, 'Teachers can message their own classes and students, not the whole school.'];
    if (in_array($aud, ['class', 'section'], true) && !in_array($class, class_options(), true)) return [null, 'Choose a class.'];
    if ($aud === 'section' && !in_array($sec, (array)cfg('portal.sections'), true)) return [null, 'Choose a section.'];
    if ($aud === 'student') {
        $q = trim((string)($_POST['student'] ?? '')); $enr = trim(explode('|', $q)[0]);
        foreach ($studentsAll as $s) if (strcasecmp($s['enrollment_no'], $enr) === 0 || strcasecmp($s['name'], $q) === 0) { $stu = (int)$s['id']; break; }
        if (!$stu) return [null, 'Pick a student from the list (type the name or enrollment number).' . ($scope !== null ? ' You can only choose students in your classes.' : '')];
    }
    if (mb_strlen($subject) < 3 || mb_strlen($subject) > 100) return [null, 'Write a short subject (3 to 100 letters).'];
    if (mb_strlen($body) < 5 || mb_strlen($body) > 1000) return [null, 'Write the message (5 to 1000 letters).'];
    return [['audience' => $aud, 'class' => $aud === 'school' || $aud === 'student' ? '' : $class, 'section' => $aud === 'section' ? $sec : '', 'student_id' => $stu, 'only_due' => $onlyDue, 'channels' => $channels, 'subject' => $subject, 'body' => $body], null];
}
function msg_audience_text(array $d, array $studentsAll): string {
    return match ($d['audience']) {
        'school' => 'All parents of the school', 'class' => 'All parents of ' . $d['class'], 'section' => 'Parents of ' . $d['class'] . '-' . $d['section'],
        default => 'Parents of ' . (array_column($studentsAll, 'name', 'id')[$d['student_id']] ?? 'one student'),
    } . ($d['only_due'] ? ', only those with a fee due' : '');
}

$preview = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($self, '', 'This page expired. Try again.');
    $act = (string)($_POST['action'] ?? '');
    if ($act === 'preview') {
        [$d, $err] = msg_read_form($scope, $studentsAll);
        if ($err) { $_SESSION['msg_form'] = $_POST; admin_redirect($self, '', $err); }
        $rec = msg_recipients($d['audience'], $d['class'], $d['section'], $d['student_id'], $d['only_due'], $scope);
        if (!$rec) { $_SESSION['msg_form'] = $_POST; admin_redirect($self, '', 'No parents match. Check the class, section or the "fee due" filter.'); }
        $_SESSION['msg_draft'] = $d; $_SESSION['msg_form'] = $_POST;
        $preview = ['d' => $d, 'rec' => $rec];
    } elseif ($act === 'send') {
        $d = $_SESSION['msg_draft'] ?? null; if (!$d) admin_redirect($self, '', 'Your draft expired. Write the message again.');
        $rec = msg_recipients($d['audience'], $d['class'], $d['section'], $d['student_id'], $d['only_due'], $scope);
        if (!$rec) admin_redirect($self, '', 'No parents match any more.');
        $res = msgx_send($uid, $d, $rec);
        audit(staff_actor(), 'message_sent', 'message', $res['id'], msg_audience_text($d, $studentsAll) . ', ' . count($rec) . ' parents, ' . implode('+', $d['channels'] ?: ['portal']));
        unset($_SESSION['msg_draft'], $_SESSION['msg_form']);
        admin_redirect('message.php?id=' . $res['id'], 'Message sent to ' . count($rec) . ' parent' . (count($rec) === 1 ? '' : 's') . '.');
    }
}
$form = $_SESSION['msg_form'] ?? [];
if (!$form && !empty($_GET['remind'])) { // from "Send reminder" on the students list
    $en = (string)$_GET['remind'];
    foreach ($studentsAll as $s) if ($s['enrollment_no'] === $en) {
        $remind = true; $form = ['audience' => 'student', 'channels' => ['whatsapp'], 'student' => $s['enrollment_no'] . ' | ' . $s['name'] . ' | ' . $s['class_name'] . '-' . $s['section'], 'subject' => 'Fee payment reminder',
                 'body' => 'Dear {parent}, this is a reminder that fees of {due} are due for {student}. You can pay online from your parent account at the school website, or at the school office. Please ignore this message if you have already paid. VPS Global School'];
        break;
    }
} if (!$preview) unset($_SESSION['msg_form']);
$f = fn(string $k, string $def = '') => (string)($form[$k] ?? $def);
$hist = $isTeacher || $me['role'] !== 'admin'
    ? all('SELECT m.*, u.name sender FROM messages m JOIN staff_users u ON u.id = m.sender_id WHERE m.sender_id = ? ORDER BY m.id DESC LIMIT 20', [$uid])
    : all('SELECT m.*, u.name sender FROM messages m JOIN staff_users u ON u.id = m.sender_id ORDER BY m.id DESC LIMIT 30');
$hols = upcoming_holidays(8); $tok = csrf_token();
admin_open('Messages', 'messages', 'messages.send'); admin_flash();
?>
<style>.msgform{display:grid;gap:12px;max-width:760px}.msgform label{display:grid;gap:4px;font-size:.9rem}.msgform textarea{width:100%;box-sizing:border-box;min-height:130px;font:inherit}.msgform input[type=text],.msgform select,.msgform input:not([type]){width:100%;box-sizing:border-box}
.opts{display:flex;gap:16px;flex-wrap:wrap}.opts label{display:flex;gap:6px;align-items:center}.seg{background:#f4f7ff;border:1px solid var(--line);border-radius:12px;padding:12px 14px}.preview{background:#fff;border:1px dashed #9db0f5;border-radius:12px;padding:12px;white-space:pre-line}</style>
<?php if ($preview): $d = $preview['d']; $rec = $preview['rec']; $sample = $rec[0]; $with = fn($ch) => count(array_filter($rec, fn($r) => $ch !== 'email' || ($r['email'] && filter_var($r['email'], FILTER_VALIDATE_EMAIL)))); ?>
  <div class="card" style="max-width:760px"><h2 style="margin-top:0">Check before sending</h2>
    <p><strong>To:</strong> <?= e(msg_audience_text($d, $studentsAll)) ?> <span class="badge b-blue"><?= count($rec) ?> parent<?= count($rec) === 1 ? '' : 's' ?></span></p>
    <p><strong>Through:</strong> Parent portal<?php foreach ($d['channels'] as $ch): ?>, <?= e(MSG_CHANNELS[$ch]) ?><?= $ch === 'email' ? ' (' . $with('email') . ' have an email address)' : '' ?><?php endforeach; ?></p>
    <p><strong>Subject:</strong> <?= e(msg_render($d['subject'], $sample)) ?></p>
    <p class="mute" style="margin-bottom:4px">What <?= e($sample['name']) ?> will read:</p><div class="preview"><?= e(msg_render($d['body'], $sample)) ?></div>
    <?php if (cfg('portal.demo_mode')): ?><p class="alert info" style="margin-top:12px">Demo: WhatsApp, email and SMS are recorded but not actually sent. Parents will see the message in their portal. Each parent gets a WhatsApp link you can use to send by hand.</p><?php endif; ?>
    <form method="post" class="row" style="margin-top:12px"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="send"><button onclick="return confirm('Send this message to <?= count($rec) ?> parent(s)?')">Send to <?= count($rec) ?> parent<?= count($rec) === 1 ? '' : 's' ?></button><a class="btn alt" href="messages.php">Edit the message</a></form></div>
<?php else: ?>
<p class="mute">Send a notice to parents: school closed, a fee reminder, or anything else. Parents always see it in their portal. You can also send it by WhatsApp, email or SMS.<?= $isTeacher ? ' As a teacher you can message the parents of your own classes and students.' : '' ?></p>
<?php if (!empty($remind)): ?><p class="alert info">Fee reminder ready. Choose how to send it below: <b>WhatsApp</b>, <b>SMS</b> or <b>Email</b>, one or more. Then press Preview.</p><?php endif; ?>
<form method="post" class="card msgform"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="preview">
  <div class="seg"><strong>Who should get it?</strong>
    <div class="opts" style="margin:8px 0"><?php foreach (['school' => 'Whole school', 'class' => 'A class', 'section' => 'A class section', 'student' => 'One student'] as $k => $l): if ($k === 'school' && $isTeacher) continue; ?>
      <label><input type="radio" name="audience" value="<?= $k ?>" <?= $f('audience', $isTeacher ? 'section' : 'school') === $k ? 'checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?></div>
    <div class="row" id="pick-class"><select name="class"><option value="">Class</option><?php foreach ($classChoices as $c): ?><option <?= $f('class') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
      <select name="section" id="pick-sec"><option value="">Section</option><?php foreach ($sections as $s): ?><option <?= $f('section') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <div id="pick-student" style="margin-top:8px"><input name="student" list="studs" placeholder="Type a student's name or enrollment number" value="<?= e($f('student')) ?>"><datalist id="studs"><?php foreach ($studentsAll as $s): ?><option value="<?= e($s['enrollment_no'] . ' | ' . $s['name'] . ' | ' . $s['class_name'] . '-' . $s['section']) ?>"><?php endforeach; ?></datalist></div>
    <?php if (!$isTeacher): ?><label class="opts" style="margin-top:8px"><span><input type="checkbox" name="only_due" value="1" <?= $f('only_due') ? 'checked' : '' ?>> Only parents who have a fee due (for fee reminders)</span></label><?php endif; ?></div>
  <div class="seg"><strong>How?</strong><div class="opts" style="margin-top:8px"><label><input type="checkbox" checked disabled> Parent portal</label>
    <?php foreach (['whatsapp' => 'WhatsApp', 'email' => 'Email', 'sms' => 'SMS'] as $k => $l): ?><label><input type="checkbox" name="channels[]" value="<?= $k ?>" <?= in_array($k, (array)($form['channels'] ?? []), true) ? 'checked' : '' ?>> <?= $l ?></label><?php endforeach; ?></div></div>
  <div class="seg"><strong>Start from a ready message</strong><div class="row" style="margin-top:8px">
    <select id="tpl"><option value="">Choose</option><option value="closed">School closed on a day</option><option value="fee">Fee payment reminder</option><option value="notice">General notice</option></select>
    <?php if ($hols): ?><select id="holpick"><option value="">or a holiday from the calendar</option><?php foreach ($hols as $h): ?><option value="<?= e($h['name'] . '|' . holiday_range_text($h)) ?>"><?= e($h['name'] . ', ' . holiday_range_text($h)) ?></option><?php endforeach; ?></select><?php endif; ?></div></div>
  <label>Subject<input name="subject" id="subj" maxlength="100" value="<?= e($f('subject')) ?>" required></label>
  <label>Message<textarea name="body" id="body" maxlength="1000" required><?= e($f('body')) ?></textarea></label>
  <p class="mute" style="margin:0">You can use <code>{parent}</code>, <code>{student}</code>, <code>{class}</code> and <code>{due}</code>. Each parent's own details are filled in.</p>
  <div><button>Preview message</button></div></form>
<script>
(function(){var s=document.getElementById("subj"),b=document.getElementById("body");
function show(){var a=document.querySelector('input[name=audience]:checked').value;document.getElementById("pick-class").style.display=(a==="class"||a==="section")?"flex":"none";document.getElementById("pick-sec").style.display=a==="section"?"":"none";document.getElementById("pick-student").style.display=a==="student"?"":"none";}
document.querySelectorAll('input[name=audience]').forEach(function(r){r.addEventListener("change",show)});show();
var T={closed:["School closed on [date]","Dear {parent}, the school will remain closed on [date] because of [reason]. Classes will resume on [date]. Thank you. VPS Global School"],fee:["Fee payment reminder","Dear {parent}, this is a reminder that fees of {due} are due for {student}. You can pay online from your parent account at the school website, or at the school office. Please ignore this message if you have already paid. VPS Global School"],notice:["Notice from VPS Global School","Dear {parent}, [write your message here]. VPS Global School"]};
document.getElementById("tpl").addEventListener("change",function(){var t=T[this.value];if(t){s.value=t[0];b.value=t[1];}});
var hp=document.getElementById("holpick");if(hp)hp.addEventListener("change",function(){if(!this.value)return;var p=this.value.split("|");s.value="School closed: "+p[0];b.value="Dear {parent}, the school will remain closed for "+p[0]+" ("+p[1]+"). Classes will resume on the next working day. Thank you. VPS Global School";});})();
</script>
<?php endif; ?>
<h2>Messages sent<?= $me['role'] === 'admin' ? ' (everyone)' : ' by you' ?></h2>
<div class="wrap"><table><thead><tr><th>When</th><th>To</th><th>Subject</th><th>Through</th><th>Parents</th><?php if ($me['role'] === 'admin'): ?><th>Sent by</th><?php endif; ?><th></th></tr></thead><tbody>
<?php foreach ($hist as $m): $d = ['audience' => $m['audience'], 'class' => (string)$m['class_name'], 'section' => (string)$m['section'], 'student_id' => (int)$m['student_id'], 'only_due' => (bool)$m['only_due']]; ?>
  <tr><td><?= e(ist($m['created_at'], 'd M Y, g:i a')) ?></td><td><?= e(msg_audience_text($d, all("SELECT id, name FROM students WHERE id = " . (int)$m['student_id']) ?: [])) ?></td><td><?= e($m['subject']) ?></td><td><?= e(implode(', ', array_map(fn($c) => ['whatsapp'=>'WhatsApp','email'=>'Email','sms'=>'SMS','portal'=>'Portal'][$c] ?? $c, explode(',', $m['channels'])))) ?></td><td><?= (int)$m['parent_count'] ?></td><?php if ($me['role'] === 'admin'): ?><td><?= e($m['sender']) ?></td><?php endif; ?><td><a href="message.php?id=<?= (int)$m['id'] ?>">Details</a></td></tr><?php endforeach; ?>
<?php if (!$hist): ?><tr><td colspan="7" class="mute">No messages sent yet.</td></tr><?php endif; ?></tbody></table></div>
<?php admin_close();
