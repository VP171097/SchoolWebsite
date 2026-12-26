<?php $nav = $page['nav'] ?? ''; $root = $page['root'] ?? ''; $items = [
  'home' => ['./', 'Home'], 'admission' => ['admission.php', 'Admission'],
  'gallery' => ['gallery.php', 'Gallery'], 'contact' => ['contact.php', 'Contact'],
  'portal' => ['portal/', 'Parent portal'],
]; ?>
<header class="site-header" id="top">
  <div class="wrap bar">
    <a class="brand" href="<?= $root ?: './' ?>" aria-label="<?= e(cfg('school.name')) ?>, home">
      <svg class="mark" viewBox="0 0 48 48" aria-hidden="true"><rect width="48" height="48" rx="14" fill="#2f4bff"/><circle cx="31" cy="15" r="7" fill="#ffc233"/><path d="M9 34c5-5 10-5 15 0 5-5 10-5 15 0v5c-5-5-10-5-15 0-5-5-10-5-15 0z" fill="#fff"/><path d="M9 26c5-4 10-4 15 0 5-4 10-4 15 0v4c-5-4-10-4-15 0-5-4-10-4-15 0z" fill="#fff" opacity=".6"/></svg>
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
