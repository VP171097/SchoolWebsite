<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/includes/school-data.php';
$page = ['title' => 'About us | VPS Global School, Noida', 'desc' => 'About VPS Global School, Noida: our founder, chairman and principal, and our vision and mission.', 'path' => 'about.php', 'nav' => 'about'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap"><h1>About VPS Global School</h1><p>Established on 6th April 2025 to give every child quality education and good values.</p></div>
</section>
<section class="section" style="padding-top:24px"><div class="wrap">
  <p style="max-width:70ch;font-size:1.1rem">Welcome to VPS Global School. The school was established on 6th April 2025 with the aim of providing quality education and nurturing young minds to become responsible and successful citizens. Our school follows a comprehensive and modern curriculum designed to meet the needs of every student.</p>
  <?php foreach ($data['messages'] as [$n, $role, $quote, $ini, $col, $paras]): ?>
  <div class="msg"><div class="av" style="background:<?= e($col) ?>"><?= e($ini) ?></div><div>
    <h3><?= e($n) ?></h3><p class="role"><?= e($role) ?></p><blockquote><?= e($quote) ?></blockquote>
    <?php foreach ($paras as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></div></div>
  <?php endforeach; ?>
</div></section>
<section class="section" style="background:var(--paper)"><div class="wrap">
  <div class="vm"><div><h2>Our vision</h2><p><?= e($data['vision']) ?></p></div>
  <div><h2>Our mission</h2><?php foreach ($data['mission'] as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div></div>
  <h2 style="margin-top:40px">Campus information</h2><p style="max-width:70ch"><?= e($data['campus']) ?></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
