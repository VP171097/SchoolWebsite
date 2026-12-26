<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/includes/school-data.php';
$page = ['title' => 'Image gallery | VPS Global School, Noida', 'desc' => 'Photos of celebrations, yoga day, picnics and activities at VPS Global School, Noida.', 'path' => 'gallery.php', 'nav' => 'gallery'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap"><h1>Image gallery</h1><p>Celebrations, competitions and everyday moments at VPS.</p></div>
</section>
<section class="section" style="padding-top:24px"><div class="wrap"><div class="albums">
  <?php foreach ($data['albums'] as [$t, $f]): $u = $data['old'] . 'sdpadminsess/webgallery/' . $f . '.jpg'; ?>
    <a href="<?= e($u) ?>" target="_blank" rel="noopener"><div class="im"><img src="<?= e($u) ?>" alt="<?= e($t) ?> at VPS Global School" loading="lazy" decoding="async"></div><div class="cap"><?= e($t) ?></div></a>
  <?php endforeach; ?>
</div>
<?php $extra = []; foreach (glob(__DIR__ . '/uploads/gallery/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [] as $f) $extra[] = 'uploads/gallery/' . rawurlencode(basename($f)); if ($extra): ?>
<h2 style="margin-top:40px">More photos</h2><div class="gallery"><?php foreach ($extra as $i): ?><a href="<?= e($i) ?>" target="_blank" rel="noopener"><img src="<?= e($i) ?>" alt="Moment from school life" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
