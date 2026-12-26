<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$base = rtrim((string)cfg('base_url', ''), '/') ?: ((!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$pages = ['' => 1.0, 'admission.php' => 0.9, 'contact.php' => 0.8, 'about.php' => 0.8, 'facilities.php' => 0.7, 'faculty.php' => 0.6, 'gallery.php' => 0.6, 'video-gallery.php' => 0.4, 'mandatory-disclosure.php' => 0.5, 'privacy.php' => 0.3, 'terms.php' => 0.3, 'refund.php' => 0.3];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($pages as $p => $prio) {
    $file = $p === '' ? 'index.php' : $p;
    echo "  <url><loc>" . htmlspecialchars("$base/$p") . "</loc><lastmod>" . date('Y-m-d', filemtime(__DIR__ . '/' . $file)) . "</lastmod><priority>$prio</priority></url>\n";
}
echo '</urlset>';
