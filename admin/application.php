<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('applications.view');
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$a = one('SELECT a.*, g.name gname, g.mobile, g.email FROM applications a JOIN guardians g ON g.id = a.guardian_id WHERE a.id = ?', [$id]);
if (!$a) admin_redirect('applications.php', '', 'Application not found.');
$self = "application.php?id=$id";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($self, '', 'This page expired. Try again.');
    $act = $_POST['action'] ?? ''; $who = staff_actor();
    if (in_array($act, ['review','verify','offer','reject'], true) && !can('applications.decide')) admin_redirect($self, '', 'Your role cannot change applications.');
    if ($act === 'offline' && !can('payments.record')) admin_redirect($self, '', 'Your role cannot record payments.');
    try {
        if ($act === 'review' && $a['status'] === 'submitted') { set_app_status($id, 'under_review', $who); admin_redirect($self, 'Marked as under review.'); }
        if ($act === 'verify') { db()->prepare('UPDATE documents SET verified = 1 - verified WHERE id = ? AND application_id = ?')->execute([(int)$_POST['doc_id'], $id]); audit($who, 'document_verify_toggle', 'application', $id, (string)$_POST['doc_id']); admin_redirect($self); }
        if ($act === 'offer') { offer_admission($id, $who, (string)($_POST['due'] ?: '') ?: null); admin_redirect($self, 'Seat offered. The admission fee invoice has been created and the parent can pay from their account.'); }
        if ($act === 'reject') { $note = trim((string)($_POST['note'] ?? '')); if ($note === '') admin_redirect($self, '', 'Add a short note for the parent.'); set_app_status($id, 'rejected', $who, $note); admin_redirect($self, 'Marked as not selected.'); }
        if ($act === 'offline') {
            $inv = one("SELECT id FROM invoices WHERE application_id = ? AND kind = 'admission'", [$id]);
            $r = record_offline_payment((int)$inv['id'], (string)($_POST['method'] ?? 'cash'), $who);
            admin_redirect($self, $r['ok'] ? 'Payment recorded. Enrollment number created.' : '', $r['ok'] ? '' : ($r['error'] ?? 'Could not record.'));
        }
    } catch (Throwable $e) { admin_redirect($self, '', $e->getMessage()); }
}
admin_open('Application', 'applications', 'applications.view');
$docs = all('SELECT * FROM documents WHERE application_id = ?', [$id]);
$inv = one("SELECT * FROM invoices WHERE application_id = ? AND kind = 'admission'", [$id]);
$stu = one('SELECT * FROM students WHERE application_id = ?', [$id]);
$log = all("SELECT * FROM audit_log WHERE entity = 'application' AND entity_id = ? ORDER BY id DESC LIMIT 30", [(string)$id]);
$tok = csrf_token();
admin_flash();
?>
<div class="row" style="margin-bottom:12px"><a class="btn alt" href="applications.php">&larr; All applications</a> <?= status_badge($a['status']) ?> <strong><?= e($a['app_no']) ?></strong></div>
<div class="grid">
  <div class="card"><h2 style="margin-top:0">Child</h2><dl class="kv">
    <dt>Name</dt><dd><?= e($a['child_name']) ?></dd><dt>Date of birth</dt><dd><?= e(fmt_date($a['dob'])) ?></dd><dt>Gender</dt><dd><?= e($a['gender']) ?></dd>
    <dt>Class</dt><dd><?= e($a['class_applying']) ?> (<?= e($a['academic_year']) ?>)</dd><dt>Previous school</dt><dd><?= e($a['previous_school'] ?: 'None given') ?></dd></dl></div>
  <div class="card"><h2 style="margin-top:0">Family</h2><dl class="kv">
    <dt>Parent login</dt><dd><?= e($a['gname']) ?> <a href="tel:<?= e($a['mobile']) ?>"><?= e($a['mobile']) ?></a></dd><dt>Father</dt><dd><?= e($a['father_name']) ?></dd><dt>Mother</dt><dd><?= e($a['mother_name']) ?></dd>
    <dt>Address</dt><dd><?= nl2br(e((string)$a['address'])) ?></dd><dt>Notes</dt><dd><?= e($a['notes'] ?: 'None') ?></dd></dl></div>
</div>

<div class="card"><h2 style="margin-top:0">Documents</h2>
  <?php if (!$docs): ?><p class="mute">No documents uploaded.</p><?php endif; ?>
  <?php foreach ($docs as $d): ?><div class="row" style="padding:6px 0"><strong><?= e(DOC_KINDS[$d['kind']] ?? $d['kind']) ?></strong>
    <a href="doc.php?id=<?= (int)$d['id'] ?>" target="_blank" rel="noopener"><?= e($d['original_name']) ?></a> <span class="mute"><?= round($d['size'] / 1024) ?> KB</span>
    <?= $d['verified'] ? '<span class="badge b-green">Verified</span>' : '<span class="badge b-grey">Not checked</span>' ?>
    <?php if (can('applications.decide')): ?><form method="post" class="inline"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>"><button class="alt" name="action" value="verify"><?= $d['verified'] ? 'Unverify' : 'Mark verified' ?></button></form><?php endif; ?></div><?php endforeach; ?></div>

<div class="card"><h2 style="margin-top:0">Decision</h2>
  <?php if ($a['status'] === 'draft'): ?><p class="mute">The parent has not submitted this application yet.</p>
  <?php elseif (in_array($a['status'], ['submitted', 'under_review'], true) && !can('applications.decide')): ?><p class="mute">Your role can view this application but not decide on it.</p>
  <?php elseif (in_array($a['status'], ['submitted', 'under_review'], true)): ?>
    <div class="row">
      <?php if ($a['status'] === 'submitted'): ?><form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button class="alt" name="action" value="review">Start review</button></form><?php endif; ?>
      <form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= $id ?>">
        <label>Admission fee due by <input type="date" name="due" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></label><button name="action" value="offer">Offer seat</button></form>
    </div>
    <form method="post" class="row" style="margin-top:12px"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= $id ?>">
      <input name="note" placeholder="Reason shown to the parent" size="46"><button class="danger" name="action" value="reject">Not selected</button></form>
  <?php elseif ($a['status'] === 'offered' && $inv): ?>
    <p>Seat offered. Admission fee <strong><?= inr((int)$inv['amount_paise']) ?></strong> (<?= e($inv['invoice_no']) ?>) is <?= e($inv['status']) ?>, due <?= e(fmt_date($inv['due_date'])) ?>.</p>
    <?php if ($inv['status'] === 'unpaid' && can('payments.record')): ?><form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= $id ?>">
      <select name="method"><option value="cash">Cash</option><option value="cheque">Cheque</option><option value="bank transfer">Bank transfer</option></select>
      <button class="alt" name="action" value="offline" onclick="return confirm('Record this payment received at the office? An enrollment number will be created.')">Record payment taken at the office</button></form><?php endif; ?>
  <?php elseif ($a['status'] === 'accepted' && $stu): ?>
    <p>Enrolled as <strong><?= e($stu['enrollment_no']) ?></strong>. <a href="student.php?id=<?= (int)$stu['id'] ?>">Open student record</a></p>
  <?php elseif ($a['status'] === 'rejected'): ?><p>Not selected. Note shown to the parent: <em><?= e($a['decision_note']) ?></em></p><?php endif; ?></div>

<div class="card"><h2 style="margin-top:0">History</h2>
  <?php foreach ($log as $l): ?><div class="mute"><?= e(ist($l['at'])) ?> · <?= e($l['actor']) ?> · <?= e($l['action']) ?> <?= e($l['detail']) ?></div><?php endforeach; ?>
  <?php if (!$log) echo '<span class="mute">No history yet.</span>'; ?></div>
<?php admin_close();
