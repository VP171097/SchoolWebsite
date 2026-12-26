<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Refund policy | VPS Global School, Noida', 'desc' => 'Fee refund policy of VPS Global School, Noida.', 'path' => 'refund.php', 'nav' => '', 'h1' => 'Refund policy', 'sub' => 'How fee refunds are handled.'];
require __DIR__ . '/includes/policy-open.php';
?>
<p class="fine">The school office needs to supply the approved refund terms. Until then, please call or email before making any payment.</p>
<h2>Ask before you pay</h2>
<p>For the refund terms that apply to registration, admission and tuition fees, contact the school office at <a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a> or <a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a>.</p>
<?php require __DIR__ . '/includes/policy-close.php'; ?>
