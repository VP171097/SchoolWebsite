<?php
declare(strict_types=1);
/** Demo-only stand-in for the Razorpay Checkout page. Disabled unless demo_mode is on. */
require __DIR__ . '/../includes/portal.php';
$g = require_guardian();
if (!cfg('portal.demo_mode') || cfg('gateway.driver') !== 'mock') { http_response_code(404); exit('Not available.'); }
$p = one("SELECT p.*, i.head, i.invoice_no, i.guardian_id FROM payments p JOIN invoices i ON i.id = p.invoice_id WHERE p.order_id = ? AND p.gateway = 'mock'", [(string)($_GET['order'] ?? $_POST['order'] ?? '')]);
if (!$p || (int)$p['guardian_id'] !== (int)$g['id']) { http_response_code(404); exit('Order not found.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok($_POST['csrf'] ?? null)) {
    if (($_POST['result'] ?? '') === 'success') {
        $gw = new MockGateway(); $payId = 'pay_mock_' . bin2hex(random_bytes(7));
        ?><!doctype html><html><body><form id="f" method="post" action="pay-return.php">
<input type="hidden" name="razorpay_order_id" value="<?= e($p['order_id']) ?>"><input type="hidden" name="razorpay_payment_id" value="<?= e($payId) ?>">
<input type="hidden" name="razorpay_signature" value="<?= e($gw->sign($p['order_id'], $payId)) ?>"><input type="hidden" name="method" value="<?= e((string)($_POST['method'] ?? 'upi')) ?>"></form><script>document.getElementById('f').submit()</script></body></html><?php
        exit;
    }
    header('Location: pay-return.php?failed=1&order=' . rawurlencode($p['order_id'])); exit;
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Demo payment page</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#e9eefc;font:16px/1.5 system-ui,sans-serif;color:#101b3d;padding:16px}
.box{background:#fff;border-radius:18px;max-width:420px;width:100%;overflow:hidden;box-shadow:0 30px 60px -30px rgba(16,27,61,.5)}
.top{background:#101b3d;color:#fff;padding:18px 22px}.top small{opacity:.7}.top b{display:block;font-size:1.8rem;margin-top:4px}
.body{padding:22px}.demo{background:#fff4d1;color:#6b4a00;border-radius:10px;padding:10px 12px;font-size:.9rem;margin-bottom:16px}
label{display:flex;gap:10px;align-items:center;border:1.5px solid #d9e1f5;border-radius:12px;padding:12px 14px;margin-bottom:10px;cursor:pointer}label:has(input:checked){border-color:#2f4bff;background:#eef3ff}
button{width:100%;font:700 1rem system-ui;padding:14px;border-radius:99px;border:0;cursor:pointer;margin-top:6px}.go{background:#2f4bff;color:#fff}.no{background:transparent;color:#4a5680;font-weight:600}</style></head>
<body><form class="box" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="order" value="<?= e($p['order_id']) ?>">
<div class="top"><small>Demo payment page for <?= e(cfg('school.name')) ?></small><b><?= inr((int)$p['amount_paise']) ?></b><small><?= e($p['head']) ?> | <?= e($p['invoice_no']) ?></small></div>
<div class="body"><p class="demo"><strong>Demo only.</strong> This page stands in for Razorpay. No real money is taken.</p>
<label><input type="radio" name="method" value="upi" checked> UPI</label><label><input type="radio" name="method" value="card"> Card</label><label><input type="radio" name="method" value="netbanking"> Net banking</label>
<button class="go" name="result" value="success">Pay <?= inr((int)$p['amount_paise']) ?></button><button class="no" name="result" value="fail">Cancel payment</button></div></form></body></html>
