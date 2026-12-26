<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/includes/school-data.php';
$page = ['title' => 'Facilities | VPS Global School, Noida', 'desc' => 'Sports, computer laboratory, library and celebrations at VPS Global School, Noida.', 'path' => 'facilities.php', 'nav' => 'facilities'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap"><h1>Our facilities</h1><p>Space to play, read, build and celebrate.</p></div>
</section>
<section class="section" style="padding-top:24px"><div class="wrap"><div class="fac">
  <?php foreach ($data['facilities'] as [$ic, $t, $d]): ?><article><div class="ico"><svg class="ic"><use href="#<?= e($ic) ?>"/></svg></div><h2 style="font-size:1.3rem"><?= e($t) ?></h2><p><?= e($d) ?></p></article><?php endforeach; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
