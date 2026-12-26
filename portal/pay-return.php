<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
require __DIR__ . '/../includes/portal-layout.php';
$g = current_guardian();
$gw = null; $ok = false; $msg = ''; $result = null; $orderId = (string)($_POST['razorpay_order_id'] ?? $_GET['order'] ?? '');

if (!empty($_GET['failed'])) { fail_payment($orderId, 'cancelled by user'); $msg = 'The payment was cancelled. You have not been charged.'; }
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = (string)($_POST['razorpay_payment_id'] ?? ''); $sig = (string)($_POST['razorpay_signature'] ?? '');
    try {
        $gw = gateway();
        if ($orderId === '' || $pid === '' || !$gw->verifyReturn($orderId, $pid, $sig)) { $msg = 'We could not verify this payment. If money was deducted, it will be reconciled and refunded, or call the office.'; audit('system', 'payment_bad_signature', 'order', $orderId); }
        else { $result = complete_payment($orderId, $pid, null, ['via' => 'browser_return'], (string)($_POST['method'] ?? '')); $ok = $result['ok']; if (!$ok) $msg = $result['error'] ?? 'Payment could not be recorded.'; }
    } catch (Throwable $e) { $msg = $e->getMessage(); }
} else { header('Location: ./'); exit; }

$pay = $orderId ? one('SELECT p.*, i.head, i.invoice_no, i.guardian_id FROM payments p JOIN invoices i ON i.id = p.invoice_id WHERE p.order_id = ?', [$orderId]) : null;
$mine = $pay && $g && (int)$pay['guardian_id'] === (int)$g['id'];
$page = portal_open($ok ? 'Payment received' : 'Payment not completed', $g);
?>
<section class="section p-section"><div class="wrap p-wrap narrow-w">
  <div class="p-card result <?= $ok ? 'is-ok' : 'is-bad' ?>">
    <?php if ($ok && $pay): ?>
      <div class="tick" aria-hidden="true">✓</div>
      <h1>Payment received</h1>
      <p><strong><?= inr((int)$pay['amount_paise']) ?></strong> paid for <?= e($pay['head']) ?>.<?= $result['receipt_no'] ? ' Receipt <strong>' . e($result['receipt_no']) . '</strong>.' : '' ?></p>
      <?php if ($mine): ?><p class="cta-row center"><a class="btn btn-primary" href="receipt.php?id=<?= (int)$pay['id'] ?>" target="_blank" rel="noopener">Open receipt</a><a class="btn btn-ghost" href="./?msg=paid">Back to my account</a></p><?php endif; ?>
    <?php else: ?>
      <div class="tick bad" aria-hidden="true">!</div>
      <h1>Payment not completed</h1>
      <p><?= e($msg ?: 'Something went wrong.') ?></p>
      <p class="cta-row center"><a class="btn btn-primary" href="./">Back to my account</a><a class="btn btn-ghost" href="tel:+91<?= e(cfg('school.phone')) ?>">Call the office</a></p>
    <?php endif; ?>
  </div>
</div></section>
<?php portal_close($page);
