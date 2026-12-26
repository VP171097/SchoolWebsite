<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Privacy policy | VPS Global School, Noida', 'desc' => 'How VPS Global School collects, uses and protects the details you share on this website.', 'path' => 'privacy.php', 'nav' => '', 'h1' => 'Privacy policy', 'sub' => 'What we collect, why, and how to ask us to delete it.'];
require __DIR__ . '/includes/policy-open.php';
?>
<p class="fine">Draft for the school's review. Have it checked by the school's legal adviser before the site goes live.</p>
<h2>What we collect</h2>
<p>When you send an enquiry we collect the parent or guardian's name and mobile number, the class applied for, and, if you choose to give them, your child's name, email address, a visit date and a message.</p>
<h2>Why we collect it</h2>
<p>Only to respond to your enquiry: to call you, arrange a campus visit and guide you through admission. We do not sell or share your details for advertising.</p>
<h2>Who can see it</h2>
<p>Members of the admissions team at <?= e(cfg('school.name')) ?>. Our hosting provider stores the data on our behalf.</p>
<h2>How long we keep it</h2>
<p>Enquiries that do not lead to admission are deleted after 12 months. If your child joins the school, the details become part of the admission record.</p>
<h2>Your choices</h2>
<p>You can ask us to correct or delete your details at any time. Write to <a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a> or call <?= e(cfg('school.phone')) ?>.</p>
<h2>Children's information</h2>
<p>This website is meant for parents and guardians. Please do not submit information on behalf of a child without a parent or guardian's consent.</p>
<h2>Cookies</h2>
<p>The site uses one session cookie to protect forms from misuse. It does not use advertising or tracking cookies.</p>
<?php require __DIR__ . '/includes/policy-close.php'; ?>
