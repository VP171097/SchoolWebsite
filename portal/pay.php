<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
require __DIR__ . '/../includes/portal-layout.php';
$g = require_guardian();
$inv = one("SELECT i.*, s.name AS student_name, s.enrollment_no, a.child_name AS applicant, a.app_no
            FROM invoices i LEFT JOIN students s ON s.id = i.student_id LEFT JOIN applications a ON a.id = i.application_id
            WHERE i.id = ? AND i.guardian_id = ?", [(int)($_GET['invoice'] ?? $_POST['invoice'] ?? 0), $g['id']]);
if (!$inv) { header('Location: ./'); exit; }
$who = $inv['student_name'] ?: $inv['applicant'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $inv['status'] === 'unpaid') {
    if (!csrf_ok($_POST['csrf'] ?? null)) $error = 'This page expired. Please try again.';
    else try {
        $pay = begin_payment((int)$inv['id'], (int)$g['id']);
        if ($pay['gateway'] === 'mock') { header('Location: mock-gateway.php?order=' . rawurlencode($pay['order_id'])); exit; }
        // Razorpay Checkout
        $gw = gateway();
        ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Opening payment…</title></head>
<body style="font-family:system-ui;text-align:center;padding:3rem"><p>Opening the secure payment window…</p>
<form id="f" method="post" action="pay-return.php"><input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_signature"></form>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
var f=document.getElementById('f');
new Razorpay({key:<?= json_encode($gw->keyId()) ?>,amount:<?= (int)$pay['amount_paise'] ?>,currency:'INR',order_id:<?= json_encode($pay['order_id']) ?>,
  name:<?= json_encode(cfg('school.name')) ?>,description:<?= json_encode($inv['head'] . ' for ' . $who) ?>,prefill:{contact:<?= json_encode($g['mobile']) ?>},theme:{color:'#2f4bff'},
  handler:function(r){f.razorpay_payment_id.value=r.razorpay_payment_id;f.razorpay_order_id.value=r.razorpay_order_id;f.razorpay_signature.value=r.razorpay_signature;f.submit();},
  modal:{ondismiss:function(){location.href='./';}}}).open();
</script></body></html><?php
        exit;
    } catch (Throwable $e) { $error = $e->getMessage(); }
}

$page = portal_open('Pay fee', $g);
?>
<section class="section p-section"><div class="wrap p-wrap narrow-w">
  <p class="crumb"><a href="./">&larr; My account</a></p>
  <h1 class="p-title">Pay <?= e($inv['head']) ?></h1>
  <div class="p-card pay-card">
    <dl class="review">
      <div><dt>For</dt><dd><?= e($who) ?><?php if ($inv['enrollment_no']): ?><br><small class="mute">Enrollment no. <?= e($inv['enrollment_no']) ?></small><?php elseif ($inv['app_no']): ?><br><small class="mute">Application <?= e($inv['app_no']) ?></small><?php endif; ?></dd></div>
      <div><dt>Invoice</dt><dd><a href="invoice.php?id=<?= (int)$inv['id'] ?>" target="_blank" rel="noopener"><?= e($inv['invoice_no']) ?></a></dd></div>
      <div><dt>Due date</dt><dd><?= e(fmt_date($inv['due_date'])) ?></dd></div>
      <div><dt>Amount</dt><dd class="amount"><?= inr((int)$inv['amount_paise']) ?></dd></div>
    </dl>
    <?php if ($error): ?><p class="alert bad" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($inv['status'] === 'paid'): ?>
      <p class="alert ok">This fee is already paid. Thank you.</p><a class="btn btn-primary" href="./">Back to my account</a>
    <?php else: ?>
      <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="invoice" value="<?= (int)$inv['id'] ?>">
        <button class="btn btn-primary btn-lg" type="submit">Pay <?= inr((int)$inv['amount_paise']) ?> securely</button></form>
      <p class="fine">You can pay by UPI, card or net banking. You will get a receipt here and by SMS as soon as the payment is confirmed.<?php if (cfg('portal.demo_mode') && cfg('gateway.driver') === 'mock'): ?> <strong>Demo mode: no real money moves.</strong><?php endif; ?></p>
    <?php endif; ?>
  </div>
</div></section>
<?php portal_close($page);
