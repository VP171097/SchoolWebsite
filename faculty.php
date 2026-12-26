<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/includes/school-data.php';
$page = ['title' => 'Faculties | VPS Global School, Noida', 'desc' => 'Teachers and staff of VPS Global School, Noida, with their designations and qualifications.', 'path' => 'faculty.php', 'nav' => 'faculty'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap"><h1>Our faculty</h1><p>Qualified and passionate teachers committed to every student&#039;s success.</p></div>
</section>
<section class="section" style="padding-top:24px"><div class="wrap"><div class="faculty">
  <?php $cols = ['#2f4bff', '#19b28a', '#ff5d73', '#e6a100', '#7b5cff']; foreach ($data['staff'] as $i => [$n, $d, $q]): $w = preg_split('/\s+/', preg_replace('/^(Mr|Mrs|Ms|Miss|Km)\.?\s+/i', '', $n)); $ini = strtoupper(substr($w[0], 0, 1) . (isset($w[1]) ? substr($w[1], 0, 1) : '')); ?>
    <article><span class="ini" style="background:<?= $cols[$i % 5] ?>"><?= e($ini) ?></span><div><h3><?= e($n) ?></h3><p><?= e($d) ?> &middot; <?= e($q) ?></p></div></article>
  <?php endforeach; ?>
</div><p class="fine" style="margin-top:20px">PRT: primary teacher. TGT: trained graduate teacher. NTT: nursery teacher. PTI: physical training instructor.</p></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
