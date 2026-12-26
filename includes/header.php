<?php $nav = $page['nav'] ?? ''; $root = $page['root'] ?? ''; $loginFlow = in_array($page['path'] ?? '', ['login.php', 'admin/'], true) || str_starts_with((string)($page['path'] ?? ''), 'portal/'); $tab = $loginFlow ? '' : ' target="_blank" rel="noopener"';  $items = [
  'home' => ['./', 'Home'], 'about' => ['about.php', 'About Us'], 'facilities' => ['facilities.php', 'Facilities'],
  'gallery' => ['gallery.php', 'Gallery', [['gallery.php', 'Image Gallery'], ['video-gallery.php', 'Video Gallery']]],
  'faculty' => ['faculty.php', 'Faculties'], 'disclosure' => ['mandatory-disclosure.php', 'Mandatory Disclosure'],
  'admission' => ['admission.php', 'Admission'], 'contact' => ['contact.php', 'Contact Us'], 'login' => ['login.php', 'Login'],
]; ?>
<header class="site-header" id="top">
  <div class="wrap bar">
    <a class="brand" href="<?= $root ?: './' ?>" aria-label="<?= e(cfg('school.name')) ?>, home">
      <img class="mark" src="<?= $root ?>assets/img/logo.png" width="46" height="46" alt="">
      <span class="brand-text"><strong><?= e(cfg('school.name')) ?></strong><small><?= e(cfg('school.city')) ?>, Sector 63A</small></span>
    </a>
    <nav class="nav" id="nav" aria-label="Main">
      <?php foreach ($items as $k => $it): [$href, $label] = $it; $sub = $it[2] ?? null; ?>
        <?php if ($sub): ?><div class="dd">
          <a href="<?= $root . $href ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?> aria-haspopup="true"><?= $label ?> <svg class="ic dd-caret" aria-hidden="true"><use href="#i-down"/></svg></a>
          <div class="dd-menu"><?php foreach ($sub as [$sh, $sl]): ?><a href="<?= $root . $sh ?>"><?= $sl ?></a><?php endforeach; ?></div></div>
        <?php else: ?><a href="<?= $root . ($href === './' ? '' : $href) ?: './' ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?><?= $k === 'login' ? $tab : '' ?>><?= $label ?></a><?php endif; ?>
      <?php endforeach; ?>
      <a class="btn btn-sun nav-cta" href="<?= $root ?>portal/signup.php">Apply now</a>
    </nav>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav" aria-label="Open menu">
      <svg class="ic"><use href="#i-menu"/></svg>
    </button>
  </div>
</header>
<main id="main">
