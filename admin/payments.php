<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selfPage = 'payments.php';
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($selfPage, '', 'This page expired. Try again.');
    if (!can('payments.record')) admin_redirect($selfPage, '', 'Your role cannot record payments.');
    $in = office_payment_input(); if (!$in['checked']) admin_redirect($selfPage, '', 'Tick the box to confirm you checked the payment.');
    $r = record_offline_payment((int)($_POST['invoice_id'] ?? 0), $in, staff_actor());
    admin_redirect($selfPage, $r['ok'] ? 'Payment recorded. Receipt ' . ($r['receipt_no'] ?? '') . ' issued.' : '', $r['ok'] ? '' : ($r['error'] ?? 'Could not record.'));
}
admin_open('Payments and reconciliation', 'payments', 'payments.view');
admin_flash();
$sum = fn(string $cond) => (int)one("SELECT COALESCE(SUM(amount_paise),0) t FROM payments WHERE status = 'paid' AND $cond")['t'];
$today = $sum("date(paid_at, '+5 hours', '+30 minutes') = date('now', 'localtime')");
$month = $sum("strftime('%Y-%m', paid_at, '+5 hours', '+30 minutes') = strftime('%Y-%m', 'now', 'localtime')");
$all = $sum('1=1');
$st = (string)($_GET['s'] ?? '');
$rows = all("SELECT p.*, i.invoice_no, i.head, COALESCE(s.name, a.child_name) who, s.enrollment_no, r.receipt_no, g.mobile FROM payments p
             JOIN invoices i ON i.id = p.invoice_id JOIN guardians g ON g.id = i.guardian_id LEFT JOIN students s ON s.id = i.student_id LEFT JOIN applications a ON a.id = i.application_id LEFT JOIN receipts r ON r.payment_id = p.id"
    . ($st ? ' WHERE p.status = ?' : '') . ' ORDER BY p.id DESC LIMIT 150', $st ? [$st] : []);
$issues = reconcile();
?>
<div class="grid" style="margin-bottom:14px"><div class="kpi"><b><?= inr($today) ?></b><span>collected today</span></div><div class="kpi"><b><?= inr($month) ?></b><span>collected this month</span></div><div class="kpi"><b><?= inr($all) ?></b><span>collected in total</span></div></div>
<?php if (can('payments.record')): $open = all("SELECT i.*, COALESCE(s.name, a.child_name) who, g.mobile FROM invoices i JOIN guardians g ON g.id = i.guardian_id LEFT JOIN students s ON s.id = i.student_id LEFT JOIN applications a ON a.id = i.application_id WHERE i.status = 'unpaid' ORDER BY i.due_date, i.id"); $tok = csrf_token(); ?>
<div class="card"><h2 style="margin-top:0">Record a payment received outside the website</h2>
  <p class="mute">Use this for UPI, Razorpay, bank transfer, card, cheque or cash that the school has received. Check the name and transaction number in Razorpay or the bank statement first. The receipt gets the same serial as the invoice.</p>
  <?php if (!$open): ?><p class="alert ok">No unpaid invoices right now.</p><?php else: ?>
  <form method="get"><label class="mute">Find the invoice <input type="search" id="invq" placeholder="Student, mobile or invoice number" style="min-width:260px"></label></form>
  <div class="wrap"><table id="openinv"><thead><tr><th>Invoice</th><th>For</th><th>Fee</th><th>Amount</th><th>Due</th><th></th></tr></thead><tbody>
  <?php foreach ($open as $o): ?><tr data-q="<?= e(strtolower($o['invoice_no'] . ' ' . $o['who'] . ' ' . $o['mobile'])) ?>"><td><b><?= e($o['invoice_no']) ?></b><br><small><a href="../portal/invoice.php?id=<?= (int)$o['id'] ?>" target="_blank" rel="noopener">Invoice</a></small></td><td><?= e($o['who']) ?><br><small class="mute"><?= e($o['mobile']) ?></small></td><td><?= e($o['head']) ?></td><td><?= inr((int)$o['amount_paise']) ?></td><td><?= e(fmt_date($o['due_date'])) ?></td><td><?php office_payment_form($o, $tok, [], 'Record payment'); ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <script>document.getElementById("invq").addEventListener("input",function(){var q=this.value.toLowerCase().trim();document.querySelectorAll("#openinv tbody tr").forEach(function(r){r.style.display=!q||r.dataset.q.indexOf(q)>-1?"":"none";});});document.querySelector("form[method=get]").addEventListener("submit",function(e){e.preventDefault();});</script>
  <?php endif; ?></div><?php endif; ?>
<div class="card"><h2 style="margin-top:0">Reconciliation checks</h2>
  <?php if (!array_filter($issues, fn($i) => $i[0] === 'bad')): ?><p class="alert ok">All checks pass. Every paid invoice has a payment and a receipt, and every student has a class and roll number.</p><?php endif; ?>
  <?php foreach ($issues as [$sev, $txt]): ?><p class="alert <?= $sev === 'bad' ? 'bad' : 'info' ?>"><?= e($txt) ?></p><?php endforeach; ?></div>
<div class="chips"><a href="payments.php" class="<?= $st === '' ? 'on' : '' ?>">All</a><?php foreach (['paid', 'created', 'failed', 'duplicate'] as $k): ?><a href="?s=<?= $k ?>" class="<?= $st === $k ? 'on' : '' ?>"><?= ucfirst($k) ?></a><?php endforeach; ?></div>
<div class="wrap"><table><thead><tr><th>When</th><th>For</th><th>Fee</th><th>Amount</th><th>Via</th><th>Status</th><th>Receipt</th><th>Transaction</th><th>Paid by / recorded by</th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr><td><?= e(ist($p['paid_at'] ?: $p['created_at'], 'd M Y, g:i a')) ?></td><td><?= e($p['who']) ?><br><small class="mute"><?= e($p['enrollment_no'] ?: $p['mobile']) ?></small></td>
  <td><?= e($p['head']) ?><br><small class="mute"><a href="../portal/invoice.php?id=<?= (int)$p['invoice_id'] ?>" target="_blank" rel="noopener"><?= e($p['invoice_no']) ?></a></small></td><td><?= inr((int)$p['amount_paise']) ?></td><td><?= e($p['gateway']) ?><?= $p['method'] ? ' · ' . e($p['method']) : '' ?></td>
  <td><span class="badge <?= ['paid' => 'b-green', 'created' => 'b-grey', 'failed' => 'b-red', 'duplicate' => 'b-sun'][$p['status']] ?? 'b-grey' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
  <td><?= $p['receipt_no'] ? '<a href="../portal/receipt.php?id=' . (int)$p['id'] . '" target="_blank" rel="noopener">' . e($p['receipt_no']) . '</a>' : '' ?></td>
  <td><small class="mute"><?= e($p['gateway_payment_id'] ?: $p['order_id']) ?></small></td>
  <td><small class="mute"><?= e((string)$p['payer_name']) ?><?= $p['recorded_by'] ? '<br>by ' . e(staff_label((string)$p['recorded_by'])) : '' ?></small></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_close();
