<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('students.view');
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = one('SELECT s.*, g.name gname, g.mobile, g.email FROM students s JOIN guardians g ON g.id = s.guardian_id WHERE s.id = ?', [$id]);
if (!$s) admin_redirect('students.php', '', 'Student not found.');
$self = "student.php?id=$id";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($self, '', 'This page expired. Try again.');
    if (!can('payments.record')) admin_redirect($self, '', 'Your role cannot record payments.');
    $inv = one('SELECT * FROM invoices WHERE id = ? AND student_id = ?', [(int)($_POST['invoice_id'] ?? 0), $id]);
    if (!$inv) admin_redirect($self, '', 'Invoice not found.');
    $r = record_offline_payment((int)$inv['id'], (string)($_POST['method'] ?? 'cash'), staff_actor());
    admin_redirect($self, $r['ok'] ? 'Payment recorded and receipt issued.' : '', $r['ok'] ? '' : ($r['error'] ?? 'Could not record.'));
}
admin_open('Student', 'students', 'students.view');
$cs = student_card($id);
$inv = all("SELECT i.*, p.id pay_id, p.gateway, p.method, r.receipt_no FROM invoices i LEFT JOIN payments p ON p.invoice_id = i.id AND p.status = 'paid' LEFT JOIN receipts r ON r.payment_id = p.id WHERE i.student_id = ? ORDER BY i.due_date, i.id", [$id]);
$log = all("SELECT * FROM audit_log WHERE (entity = 'student' AND entity_id = ?) OR (entity = 'application' AND entity_id = ?) ORDER BY id DESC LIMIT 20", [(string)$id, (string)$s['application_id']]);
$tok = csrf_token(); admin_flash();
?>
<div class="row" style="margin-bottom:12px"><a class="btn alt" href="students.php">&larr; All students</a> <strong><?= e($s['enrollment_no']) ?></strong> <span class="badge b-green"><?= e(ucfirst($s['status'])) ?></span></div>
<div class="grid">
  <div class="card"><h2 style="margin-top:0"><?= e($s['name']) ?></h2><dl class="kv">
    <dt>Enrollment no.</dt><dd><strong><?= e($s['enrollment_no']) ?></strong></dd>
    <dt>Class</dt><dd><?= e($cs['class_name'] ?? '') ?>-<?= e($cs['section'] ?? '') ?> (<?= e($cs['academic_year'] ?? '') ?>)</dd><dt>Roll no.</dt><dd><?= (int)($cs['roll_no'] ?? 0) ?></dd>
    <dt>Date of birth</dt><dd><?= e(fmt_date($s['dob'])) ?></dd><dt>Gender</dt><dd><?= e($s['gender']) ?></dd><dt>Admitted on</dt><dd><?= e(fmt_date($s['admitted_on'])) ?></dd></dl></div>
  <div class="card"><h2 style="margin-top:0">Parent</h2><dl class="kv"><dt>Name</dt><dd><?= e($s['gname']) ?></dd><dt>Mobile</dt><dd><a href="tel:<?= e($s['mobile']) ?>"><?= e($s['mobile']) ?></a></dd>
    <dt>Application</dt><dd><?php $ap = one('SELECT id, app_no FROM applications WHERE id = ?', [$s['application_id']]); ?><a href="application.php?id=<?= (int)$ap['id'] ?>"><?= e($ap['app_no']) ?></a></dd></dl></div>
</div>
<h2>Fee ledger</h2>
<div class="wrap"><table><thead><tr><th>Invoice</th><th>Fee</th><th>Due date</th><th>Amount</th><th>Status</th><th>Receipt</th><?php if (can('payments.record')): ?><th>Record payment at office</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($inv as $i): $st = invoice_state($i); ?><tr><td><?= e($i['invoice_no']) ?></td><td><?= e($i['head']) ?></td><td><?= e(fmt_date($i['due_date'])) ?></td><td><?= inr((int)$i['amount_paise']) ?></td>
  <td><?= status_badge($st) ?><?= $i['paid_at'] ? '<br><small class="mute">' . e(ist($i['paid_at'], 'd M Y')) . ' · ' . e((string)($i['method'] ?: $i['gateway'])) . '</small>' : '' ?></td>
  <td><?= $i['pay_id'] ? '<a href="../portal/receipt.php?id=' . (int)$i['pay_id'] . '" target="_blank" rel="noopener">' . e($i['receipt_no']) . '</a>' : '' ?></td>
  <?php if (can('payments.record')): ?><td><?php if ($i['status'] === 'unpaid'): ?><form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="invoice_id" value="<?= (int)$i['id'] ?>">
    <select name="method"><option value="cash">Cash</option><option value="cheque">Cheque</option><option value="bank transfer">Bank transfer</option></select><button class="alt" onclick="return confirm('Record <?= e(inr((int)$i['amount_paise'])) ?> received for <?= e($i['head']) ?>?')">Record</button></form><?php endif; ?></td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div>
<h2>History</h2><div class="card"><?php foreach ($log as $l): ?><div class="mute"><?= e(ist($l['at'])) ?> · <?= e($l['actor']) ?> · <?= e($l['action']) ?> <?= e($l['detail']) ?></div><?php endforeach; ?></div>
<?php admin_close();
