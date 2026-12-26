<?php
/** @var array $page  keys: title, desc, path, nav, noindex */
$name   = cfg('school.name');
$base   = rtrim((string)cfg('base_url', ''), '/');
$canon  = $base ? $base . '/' . ltrim($page['path'] ?? '', '/') : '';
$assetV = (string)max(filemtime(__DIR__ . '/../assets/css/style.css'), filemtime(__DIR__ . '/../assets/css/fonts.css')); // changes whenever the CSS does, so browsers never keep an old copy
$root = $page['root'] ?? '';
csrf_token(); // start the session before any output so the cookie can be sent
?><!doctype html>
<html lang="en-IN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($page['title']) ?></title>
<meta name="description" content="<?= e($page['desc']) ?>">
<meta name="theme-color" content="#2f4bff">
<?php if (!empty($page['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
<?php if ($canon): ?><link rel="canonical" href="<?= e($canon) ?>"><?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:title" content="<?= e($page['title']) ?>">
<meta property="og:description" content="<?= e($page['desc']) ?>">
<meta property="og:locale" content="en_IN">
<?php if ($base): ?><meta property="og:image" content="<?= e($base) ?>/assets/img/og.png"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= $root ?>assets/img/favicon.png" type="image/png">
<link rel="apple-touch-icon" href="<?= $root ?>assets/img/icon-192.png">
<link rel="manifest" href="<?= $root ?>manifest.webmanifest">
<link rel="preload" href="<?= $root ?>assets/fonts/bricolage-grotesque.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= $root ?>assets/css/fonts.css?v=<?= $assetV ?>">
<link rel="stylesheet" href="<?= $root ?>assets/css/style.css?v=<?= $assetV ?>">
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'School',
    'name' => $name,
    'url' => $base ?: null,
    'telephone' => '+91' . cfg('school.phone'),
    'email' => cfg('school.email'),
    'foundingDate' => '2025-04-06',
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'FNG Road, Sector 63A', 'addressLocality' => 'Noida', 'addressRegion' => 'Uttar Pradesh', 'postalCode' => '201301', 'addressCountry' => 'IN'],
    'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'], 'opens' => '07:30', 'closes' => '14:00']],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<?php require __DIR__ . '/icons.php'; ?>
