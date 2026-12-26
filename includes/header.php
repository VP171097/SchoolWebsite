<?php $nav = $page['nav'] ?? ''; $root = $page['root'] ?? ''; $items = [
  'home' => ['./', 'Home'], 'admission' => ['admission.php', 'Admission'],
  'gallery' => ['gallery.php', 'Gallery'], 'contact' => ['contact.php', 'Contact'],
  'portal' => ['portal/', 'Parent portal'],
]; ?>
<header class="site-header" id="top">
  <div class="wrap bar">
    <a class="brand" href="<?= $root ?: './' ?>" aria-label="<?= e(cfg('school.name')) ?>, home">
      <img class="mark" src="<?= $root ?>assets/img/logo.png" width="46" height="46" alt="">
      <span class="brand-text"><strong><?= e(cfg('school.name')) ?></strong><small><?= e(cfg('school.city')) ?>, Sector 63A</small></span>
    </a>
    <nav class="nav" id="nav" aria-label="Main">
      <?php foreach ($items as $k => [$href, $label]): ?>
        <a href="<?= $root . ($href === './' ? '' : $href) ?: './' ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
      <a class="btn btn-sun nav-cta" href="<?= $root ?>portal/apply.php?new=1">Apply now</a>
    </nav>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav" aria-label="Open menu">
      <svg class="ic"><use href="#i-menu"/></svg>
    </button>
  </div>
</header>
<main id="main">
