<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Terms and conditions | VPS Global School, Noida', 'desc' => 'Terms of use for the VPS Global School website.', 'path' => 'terms.php', 'nav' => '', 'h1' => 'Terms and conditions', 'sub' => 'Rules for using this website.'];
require __DIR__ . '/includes/policy-open.php';
?>
<p class="fine">Draft for the school's review. Replace with the school's approved wording before launch.</p>
<h2>Using this website</h2>
<p>The information here is for parents, students and visitors to learn about <?= e(cfg('school.name')) ?>. Please use it lawfully and do not try to disrupt or misuse it.</p>
<h2>Accuracy</h2>
<p>We work to keep the site current, but fees, dates and policies can change. Confirm anything important with the school office before acting on it.</p>
<h2>Admission</h2>
<p>Sending an enquiry does not guarantee a seat. Admission follows the process described on the <a href="admission.php">admission page</a>.</p>
<h2>Content</h2>
<p>Text, logos and images belong to the school or its licensors. Please ask before reusing them.</p>
<h2>Contact</h2>
<p>Questions about these terms: <a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a>.</p>
<?php require __DIR__ . '/includes/policy-close.php'; ?>
