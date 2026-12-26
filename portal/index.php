<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
require __DIR__ . '/../includes/portal-layout.php';
$g = require_guardian();
$year = (string)cfg('portal.academic_year');

// Parents can discard a draft they no longer want. Submitted applications cannot be deleted here.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_draft') {
    $d = csrf_ok($_POST['csrf'] ?? null) ? app_for_guardian((int)($_POST['id'] ?? 0), (int)$g['id']) : null;
    if ($d && $d['status'] === 'draft') {
        foreach (all('SELECT stored_name FROM documents WHERE application_id = ?', [$d['id']]) as $f) @unlink(docs_dir() . '/' . $f['stored_name']);
        db()->prepare('DELETE FROM documents WHERE application_id = ?')->execute([$d['id']]);
        db()->prepare("DELETE FROM applications WHERE id = ? AND status = 'draft'")->execute([$d['id']]);
        audit('guardian:' . $g['id'], 'draft_deleted', 'application', (int)$d['id'], $d['app_no']);
        header('Location: ./?msg=deleted'); exit;
    }
    header('Location: ./'); exit;
}

$students = all('SELECT id FROM students WHERE guardian_id = ? ORDER BY id', [$g['id']]);
$apps = all("SELECT * FROM applications WHERE guardian_id = ? AND status != 'accepted' ORDER BY id DESC", [$g['id']]);
$flash = $_GET['msg'] ?? '';
$page = portal_open('My account', $g);

$steps = ['Application' => 0, 'Submitted' => 1, 'Review' => 2, 'Seat offered' => 3, 'Enrolled' => 4];
$pos = ['draft' => 0, 'submitted' => 1, 'under_review' => 2, 'offered' => 3, 'accepted' => 4];
?>
<section class="section p-section">
  <div class="wrap p-wrap">
    <h1 class="p-title">Hello, <?= e(explode(' ', $g['name'])[0]) ?></h1>
    <?php $nextHol = upcoming_holidays(3); $inbox = guardian_inbox((int)$g['id'], 5); ?>
    <?php if ($inbox): ?><div class="card p-card" style="margin-bottom:16px"><h2 style="margin-top:0">Messages from the school</h2>
      <?php foreach ($inbox as $mm): ?><div style="padding:8px 0;border-top:1px solid #e1e8fb"><strong><?= e($mm['subject']) ?></strong> <small class="mute"><?= e(ist($mm['created_at'], 'd M Y, g:i a')) ?></small><div style="white-space:pre-line"><?= e($mm['rendered']) ?></div></div><?php endforeach; ?></div><?php endif; ?>
    <?php if ($nextHol): ?><p class="alert info" role="status"><strong>School calendar:</strong> <?= e($nextHol[0]['name']) ?>, <?= e(holiday_range_text($nextHol[0])) ?>. <a href="calendar.php">See the full calendar</a></p><?php endif; ?>
    <?php if ($flash === 'submitted'): ?><p class="alert ok" role="status">Application submitted. The office will review it and contact you.</p><?php endif; ?>
    <?php if ($flash === 'welcomeback'): ?><p class="alert info" role="status">This number is already registered, so we signed you in.</p><?php endif; ?>
    <?php if ($flash === 'deleted'): ?><p class="alert info" role="status">Draft deleted.</p><?php endif; ?>
    <?php if ($flash === 'paid'): ?><p class="alert ok" role="status">Payment received. Your receipt is ready below.</p><?php endif; ?>

    <?php foreach ($students as $sr): $s = student_card((int)$sr['id']);
        $inv = all("SELECT i.*, r.receipt_no, p.id AS pay_id FROM invoices i
                    LEFT JOIN payments p ON p.invoice_id = i.id AND p.status = 'paid'
                    LEFT JOIN receipts r ON r.payment_id = p.id
                    WHERE i.student_id = ? AND i.academic_year = ? ORDER BY i.due_date, i.id", [$s['id'], $year]);
        $due = 0; $overdue = 0;
        foreach ($inv as $i) if ($i['status'] === 'unpaid') { $due += (int)$i['amount_paise']; if ($i['due_date'] < date('Y-m-d')) $overdue += (int)$i['amount_paise']; }
    ?>
    <article class="p-card child">
      <header class="child-head">
        <div class="avatar sm" aria-hidden="true"><?= e(mb_substr($s['name'], 0, 1)) ?></div>
        <div>
          <h2><?= e($s['name']) ?></h2>
          <p class="meta">Enrollment no. <strong><?= e($s['enrollment_no']) ?></strong>
            <?php if ($s['class_name']): ?> &nbsp;|&nbsp; Class <?= e(preg_replace('/^Class /', '', $s['class_name'])) ?>-<?= e($s['section']) ?> &nbsp;|&nbsp; Roll no. <strong><?= (int)$s['roll_no'] ?></strong><?php endif; ?></p>
        </div>
        <div class="due-box <?= $overdue ? 'is-over' : ($due ? 'is-due' : 'is-clear') ?>">
          <?php if ($due): ?><span>Fees to pay</span><strong><?= inr($due) ?></strong><?php if ($overdue): ?><em>includes <?= inr($overdue) ?> overdue</em><?php endif; ?>
          <?php else: ?><span>Fees</span><strong>All paid</strong><?php endif; ?>
        </div>
      </header>
      <?php $att = attendance_summary((int)$s['id'], $year); if ($att['days']): ?>
      <div class="att">
        <div><span class="mute">Attendance this year</span><strong class="att-pct"><?= (int)$att['pct'] ?>%</strong><small class="mute"><?= (int)$att['came'] ?> of <?= (int)$att['days'] ?> school days<?= $att['absent'] ? ', ' . (int)$att['absent'] . ' absent' : '' ?></small></div>
        <ul class="att-days" aria-label="Last seven school days"><?php foreach ($att['recent'] as $r): ?><li class="<?= e($r['status']) ?>" title="<?= e(fmt_date($r['on_date']) . ': ' . (ATT_STATUS[$r['status']] ?? $r['status']) . ', marked by ' . $r['by_name']) ?>"><span><?= e(date('D', strtotime($r['on_date']))) ?></span><b><?= $r['status'] === 'present' ? '✓' : ($r['status'] === 'late' ? 'L' : 'A') ?></b></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
      <div class="table-wrap"><table class="data inv">
        <thead><tr><th>Fee</th><th>Due date</th><th>Amount</th><th>Status</th><th><span class="sr">Action</span></th></tr></thead>
        <tbody>
        <?php foreach ($inv as $i): $st = invoice_state($i); ?>
          <tr>
            <td data-l="Fee"><?= e($i['head']) ?><br><small class="mute"><a href="invoice.php?id=<?= (int)$i['id'] ?>" target="_blank" rel="noopener">Invoice <?= e($i['invoice_no']) ?></a></small></td>
            <td data-l="Due date"><?= e(fmt_date($i['due_date'])) ?></td>
            <td data-l="Amount"><strong><?= inr((int)$i['amount_paise']) ?></strong></td>
            <td data-l="Status"><?= status_badge($st) ?><?php if ($i['paid_at']): ?><br><small class="mute"><?= e(ist($i['paid_at'], 'd M Y')) ?></small><?php endif; ?></td>
            <td class="act"><?php if ($i['status'] === 'unpaid'): ?><a class="btn btn-primary btn-sm" href="pay.php?invoice=<?= (int)$i['id'] ?>">Pay <?= inr((int)$i['amount_paise']) ?></a>
              <?php elseif ($i['pay_id']): ?><a class="btn btn-ghost btn-sm" href="receipt.php?id=<?= (int)$i['pay_id'] ?>" target="_blank" rel="noopener">Receipt <?= e($i['receipt_no']) ?></a><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$inv): ?><tr><td colspan="5" class="mute">No fees are due right now. New fees appear here when the office raises them.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </article>
    <?php endforeach; ?>

    <?php foreach ($apps as $a):
        $adm = $a['status'] === 'offered' ? one("SELECT * FROM invoices WHERE application_id = ? AND kind = 'admission'", [$a['id']]) : null;
        $p = $pos[$a['status']] ?? -1;
    ?>
    <article class="p-card app">
      <header class="app-head">
        <div><h2><?= e($a['child_name'] ?: 'New application') ?></h2>
          <p class="meta"><?= e($a['app_no']) ?><?php if ($a['class_applying']): ?> &nbsp;|&nbsp; Applying for <?= e($a['class_applying']) ?><?php endif; ?> &nbsp;|&nbsp; <?= e($a['academic_year']) ?></p></div>
        <?= status_badge($a['status']) ?>
      </header>
      <?php if ($p >= 0): ?>
      <ol class="tracker" aria-label="Application progress">
        <?php foreach ($steps as $label => $n): ?><li class="<?= $n < $p ? 'done' : ($n === $p ? 'now' : '') ?>"><span><?= $n < $p ? '✓' : $n + 1 ?></span><?= e($label) ?></li><?php endforeach; ?>
      </ol>
      <?php endif; ?>

      <?php if ($a['status'] === 'draft'): ?>
        <p>Your application is saved. Pick up where you left off.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="apply.php?id=<?= (int)$a['id'] ?>&step=<?= (int)max(1, $a['step']) ?>">Continue application</a>
          <form method="post" onsubmit="return confirm('Delete this draft? Anything you entered and any documents you uploaded will be removed.')">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_draft"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button class="btn btn-ghost btn-danger" type="submit">Delete draft</button></form>
        </div>
      <?php elseif ($a['status'] === 'submitted'): ?>
        <p>We have received your application. The office will check it and contact you on <?= e($g['mobile']) ?>.</p>
        <a class="link-btn" href="apply.php?id=<?= (int)$a['id'] ?>&step=4">View what you submitted</a>
      <?php elseif ($a['status'] === 'under_review'): ?>
        <p>The office is reviewing your documents and will call you about the next step.</p>
        <a class="link-btn" href="apply.php?id=<?= (int)$a['id'] ?>&step=4">View what you submitted</a>
      <?php elseif ($a['status'] === 'offered' && $adm): ?>
        <div class="alert info"><strong>A seat is offered for <?= e($a['child_name']) ?>.</strong> Pay the admission fee by <?= e(fmt_date($adm['due_date'])) ?> to confirm it. Your child's enrollment number is created as soon as the payment is received.</div>
        <?php if ($adm['status'] === 'unpaid'): ?><a class="btn btn-sun" href="pay.php?invoice=<?= (int)$adm['id'] ?>">Accept seat and pay <?= inr((int)$adm['amount_paise']) ?></a><?php endif; ?>
      <?php elseif ($a['status'] === 'rejected'): ?>
        <p class="alert bad"><?= e($a['decision_note'] ?: 'We are not able to offer a seat this year.') ?></p>
        <p class="fine">Questions? Call the office on <a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a>.</p>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>

    <?php if (!$students && !$apps): ?>
      <div class="p-card empty-p"><h2>Start your child's admission</h2><p>It takes about 10 minutes. You can save and finish later.</p></div>
    <?php endif; ?>

    <p class="cta-row"><a class="btn btn-ghost" href="apply.php?new=1">Start a new application</a>
      <a class="btn btn-ghost" href="https://wa.me/<?= e(cfg('school.whatsapp')) ?>" target="_blank" rel="noopener">Ask the office on WhatsApp</a></p>
  </div>
</section>
<?php portal_close($page);
