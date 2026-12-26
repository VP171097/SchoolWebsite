<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
http_response_code(404);
$page = ['title' => 'Page not found | VPS Global School', 'desc' => 'This page could not be found.', 'path' => '404.php', 'nav' => '', 'noindex' => true, 'h1' => 'We could not find that page', 'sub' => 'It may have moved. Try one of these instead.'];
require __DIR__ . '/includes/policy-open.php';
?>
<ul class="doc-list"><li><a href="./">Home</a></li><li><a href="admission.php">Admission</a></li><li><a href="contact.php">Contact</a></li></ul>
<?php require __DIR__ . '/includes/policy-close.php'; ?>
