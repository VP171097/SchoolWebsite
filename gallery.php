<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Gallery | VPS Global School, Noida', 'desc' => 'Photos from classrooms, sports days and celebrations at VPS Global School, Noida.', 'path' => 'gallery.php', 'nav' => 'gallery'];
$imgs = [];
foreach (glob(__DIR__ . '/uploads/gallery/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $f) $imgs[] = 'uploads/gallery/' . rawurlencode(basename($f));
sort($imgs);
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap"><h1>Life at VPS in pictures</h1><p>Classrooms, sports, celebrations and everyday moments from the school.</p></div>
</section>
<section class="section" style="padding-top:24px">
  <div class="wrap">
    <?php if ($imgs): ?>
      <div class="gallery">
        <?php foreach ($imgs as $i): ?><a href="<?= e($i) ?>" target="_blank" rel="noopener"><img src="<?= e($i) ?>" alt="Moment from school life at VPS Global School" loading="lazy" decoding="async"></a><?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty">
        <h2>Photos are on their way</h2>
        <p>The first campus photos will appear here. In the meantime, the best way to see the school is to <a href="index.php#visit">book a visit</a>.</p>
        <p class="fine">For staff: upload .jpg, .png or .webp files to <code>uploads/gallery/</code> and they show up here automatically. Resize photos to about 1600 px wide first.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
