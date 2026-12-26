<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_open('Payments and reconciliation', 'payments', 'payments.view');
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
<div class="card"><h2 style="margin-top:0">Reconciliation checks</h2>
  <?php if (!array_filter($issues, fn($i) => $i[0] === 'bad')): ?><p class="alert ok">All checks pass. Every paid invoice has a payment and a receipt, and every student has a class and roll number.</p><?php endif; ?>
  <?php foreach ($issues as [$sev, $txt]): ?><p class="alert <?= $sev === 'bad' ? 'bad' : 'info' ?>"><?= e($txt) ?></p><?php endforeach; ?></div>
<div class="chips"><a href="payments.php" class="<?= $st === '' ? 'on' : '' ?>">All</a><?php foreach (['paid', 'created', 'failed', 'duplicate'] as $k): ?><a href="?s=<?= $k ?>" class="<?= $st === $k ? 'on' : '' ?>"><?= ucfirst($k) ?></a><?php endforeach; ?></div>
<div class="wrap"><table><thead><tr><th>When</th><th>For</th><th>Fee</th><th>Amount</th><th>Via</th><th>Status</th><th>Receipt</th><th>Reference</th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr><td><?= e(ist($p['paid_at'] ?: $p['created_at'], 'd M Y, g:i a')) ?></td><td><?= e($p['who']) ?><br><small class="mute"><?= e($p['enrollment_no'] ?: $p['mobile']) ?></small></td>
  <td><?= e($p['head']) ?><br><small class="mute"><?= e($p['invoice_no']) ?></small></td><td><?= inr((int)$p['amount_paise']) ?></td><td><?= e($p['gateway']) ?><?= $p['method'] ? ' · ' . e($p['method']) : '' ?></td>
  <td><span class="badge <?= ['paid' => 'b-green', 'created' => 'b-grey', 'failed' => 'b-red', 'duplicate' => 'b-sun'][$p['status']] ?? 'b-grey' ?>"><?= e(ucfirst($p['status'])) ?></span></td>
  <td><?= $p['receipt_no'] ? '<a href="../portal/receipt.php?id=' . (int)$p['id'] . '" target="_blank" rel="noopener">' . e($p['receipt_no']) . '</a>' : '' ?></td>
  <td><small class="mute"><?= e($p['gateway_payment_id'] ?: $p['order_id']) ?></small></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_close();
