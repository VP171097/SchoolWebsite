<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
$g = current_guardian();
$r = one("SELECT i.*, gu.name AS guardian_name, gu.mobile, s.name AS student_name, s.enrollment_no, a.child_name AS applicant, a.app_no, a.class_applying
          FROM invoices i JOIN guardians gu ON gu.id = i.guardian_id LEFT JOIN students s ON s.id = i.student_id LEFT JOIN applications a ON a.id = i.application_id
          WHERE i.id = ?", [(int)($_GET['id'] ?? 0)]);
if (!$r || !(can('students.view') || can('payments.view') || ($g && (int)$g['id'] === (int)$r['guardian_id']))) { http_response_code(404); exit('Invoice not found.'); }
$paid = $r['status'] === 'paid';
$pay = $paid ? one("SELECT p.id, p.method, p.gateway, p.gateway_payment_id, rc.receipt_no FROM payments p JOIN receipts rc ON rc.payment_id = p.id WHERE p.invoice_id = ? AND p.status = 'paid'", [$r['id']]) : null;
$cs = $r['student_id'] ? student_card((int)$r['student_id'], $r['academic_year']) : null;
$state = invoice_state($r);
?><!doctype html><html lang="en-IN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Invoice <?= e($r['invoice_no']) ?></title>
<style>
@font-face{font-family:B;src:url(../assets/fonts/bricolage-grotesque.woff2);font-weight:500 800}
@font-face{font-family:F;src:url(../assets/fonts/figtree.woff2);font-weight:400 700}
body{margin:0;background:#eef3ff;font:16px/1.55 F,system-ui,sans-serif;color:#101b3d;padding:24px}
.sheet{max-width:720px;margin:0 auto;background:#fff;border-radius:18px;padding:36px;box-shadow:0 30px 60px -36px rgba(31,51,196,.5);position:relative;overflow:hidden}
.band{position:absolute;left:0;top:0;right:0;height:8px;background:linear-gradient(90deg,#2f4bff,#ffc233)}
h1{font:800 1.6rem B,system-ui;margin:0}.top{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:24px}
.brand{display:flex;gap:14px;align-items:center}.brand img{border-radius:12px}
.no{text-align:right}.no b{display:block;font:700 1.2rem B,system-ui;color:#1f33c4}.mute{color:#4a5680;font-size:.9rem}
table{width:100%;border-collapse:collapse;margin:20px 0}td,th{padding:10px 0;border-bottom:1px solid #d9e1f5;text-align:left}th{width:38%;color:#4a5680;font-weight:500}
.total{display:flex;justify-content:space-between;align-items:center;background:#eef3ff;border-radius:12px;padding:16px 18px;margin-top:8px}.total b{font:800 1.6rem B,system-ui}
.stamp{display:inline-block;border:2px solid;border-radius:8px;padding:2px 10px;font-weight:700;transform:rotate(-4deg)}.s-paid{color:#0b5c45;border-color:#19b28a}.s-due{color:#8a5a00;border-color:#ffc233}.s-overdue{color:#a31d2e;border-color:#e0475b}
.actions{max-width:720px;margin:16px auto;text-align:center}button,.actions a{font:700 1rem F;padding:12px 22px;border-radius:99px;border:0;background:#2f4bff;color:#fff;cursor:pointer;text-decoration:none;display:inline-block;margin:0 4px}
@media print{body{background:#fff;padding:0}.sheet{box-shadow:none;border-radius:0}.actions{display:none}}
</style></head><body>
<div class="sheet"><div class="band"></div>
  <div class="top"><div class="brand"><img src="../assets/img/logo.png" alt="" width="72" height="72"><div><h1><?= e(cfg('school.name')) ?></h1><div class="mute"><?= e(cfg('school.address')) ?><br>Phone <?= e(cfg('school.phone')) ?> | <?= e(cfg('school.email')) ?></div></div></div>
    <div class="no"><span class="mute">Fee invoice</span><b><?= e($r['invoice_no']) ?></b><span class="mute">Raised <?= e(ist($r['created_at'], 'd M Y')) ?></span></div></div>
  <table>
    <tr><th>Bill to</th><td><?= e($r['guardian_name']) ?> <span class="mute">(<?= e($r['mobile']) ?>)</span></td></tr>
    <tr><th>Student</th><td><?= e($r['student_name'] ?: $r['applicant']) ?></td></tr>
    <?php if ($r['enrollment_no']): ?><tr><th>Enrollment no.</th><td><strong><?= e($r['enrollment_no']) ?></strong><?php if ($cs && $cs['class_name']): ?> <span class="mute">| <?= e($cs['class_name']) ?>-<?= e($cs['section']) ?>, roll <?= (int)$cs['roll_no'] ?></span><?php endif; ?></td></tr>
    <?php elseif ($r['app_no']): ?><tr><th>Application no.</th><td><?= e($r['app_no']) ?><?= $r['class_applying'] ? ' <span class="mute">| ' . e($r['class_applying']) . '</span>' : '' ?></td></tr><?php endif; ?>
    <tr><th>Fee</th><td><?= e($r['head']) ?> <span class="mute">(<?= e($r['academic_year']) ?>)</span></td></tr>
    <tr><th>Due date</th><td><?= e(fmt_date($r['due_date'])) ?></td></tr>
    <?php if ($pay): ?><tr><th>Paid by receipt</th><td><strong><?= e($pay['receipt_no']) ?></strong> <span class="mute">| <?= e(ucfirst((string)($pay['method'] ?: $pay['gateway']))) ?> | <?= e((string)$pay['gateway_payment_id']) ?> | <a href="receipt.php?id=<?= (int)$pay['id'] ?>">view receipt</a></span></td></tr><?php endif; ?>
  </table>
  <div class="total"><span>Amount <?= $paid ? 'paid' : 'to pay' ?> <span class="stamp s-<?= e($state) ?>"><?= $paid ? 'PAID' : ($state === 'overdue' ? 'OVERDUE' : 'DUE') ?></span></span><b><?= inr((int)$r['amount_paise']) ?></b></div>
  <?php if (!$paid): ?><p class="mute" style="margin-top:20px">Pay online from the parent account, or at the school office (Mon to Sat, 7:30 am to 2:00 pm) quoting <?= e($r['invoice_no']) ?>.</p><?php endif; ?>
  <p class="mute" style="margin-top:20px">This is a computer-generated invoice and does not need a signature.<?php if (cfg('portal.demo_mode')): ?> <strong>Demo data. Not a real invoice.</strong><?php endif; ?></p>
</div>
<div class="actions"><button onclick="print()">Print or save as PDF</button></div>
</body></html>
