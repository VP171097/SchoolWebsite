<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/includes/school-data.php';
$page = ['title' => 'Video gallery | VPS Global School, Noida', 'desc' => 'Watch videos from VPS Global School, Noida.', 'path' => 'video-gallery.php', 'nav' => 'gallery'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap"><h1>Video gallery</h1><p>School life on video.</p></div>
</section>
<section class="section" style="padding-top:24px"><div class="wrap">
  <div class="empty"><h2>Watch us on YouTube</h2><p>Our latest videos, from events to classroom moments, are on the school&#039;s YouTube channel.</p>
  <p><a class="btn" href="<?= e(cfg('school.social.youtube')) ?>" target="_blank" rel="noopener">Open the YouTube channel</a></p></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
