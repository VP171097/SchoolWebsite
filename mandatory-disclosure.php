<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/includes/school-data.php'; $d = $data['disclosure']; $docBase = $data['old'] . 'webdocuments/';
$page = ['title' => 'Mandatory disclosure | VPS Global School, Noida', 'desc' => 'Mandatory public disclosure of VPS Global School, Noida: general information, documents, staff and infrastructure.', 'path' => 'mandatory-disclosure.php', 'nav' => 'disclosure'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
$kv = function (array $rows) { echo '<div class="table-wrap"><table class="data"><thead><tr><th>No.</th><th>Information</th><th>Details</th></tr></thead><tbody>'; foreach ($rows as $i => [$a, $b]) echo '<tr><td>' . ($i + 1) . '</td><td>' . e($a) . '</td><td>' . e($b) . '</td></tr>'; echo '</tbody></table></div>'; };
$docs = function (array $rows) use ($docBase) { echo '<div class="table-wrap"><table class="data"><thead><tr><th>No.</th><th>Document or information</th><th>Document</th></tr></thead><tbody>'; foreach ($rows as $i => [$a, $f]) echo '<tr><td>' . ($i + 1) . '</td><td>' . e($a) . '</td><td><a href="' . e($docBase . $f) . '" target="_blank" rel="noopener">View</a></td></tr>'; echo '</tbody></table></div>'; };
?>
<section class="page-hero"><div class="wrap"><h1>Mandatory disclosure</h1><p>Official information about the school, kept in one place so parents can check it any time.</p></div></section>
<section class="section disc" style="padding-top:8px"><div class="wrap">
  <h2>A. General information</h2><?php $kv($d['general']); ?>
  <h2>B. Documents and information</h2><?php $docs($d['documents']); ?>
  <h2>Fees, calendar and committees</h2><?php $docs($d['academics']); ?>
  <h2>C. Results and academics</h2><p class="mute">The school was established in April 2025, so there are no board results to publish yet.</p>
  <h2>D. Staff (teaching)</h2><?php $kv($d['staff']); ?>
  <h2>E. School infrastructure</h2><?php $kv($d['infra']); ?>
  <h2>F. Teacher details</h2>
  <div class="table-wrap"><table class="data"><thead><tr><th>No.</th><th>Teacher</th><th>Designation</th><th>Qualification</th></tr></thead><tbody>
  <?php foreach ($data['staff'] as $i => [$n, $g, $q]): ?><tr><td><?= $i + 1 ?></td><td><?= e($n) ?></td><td><?= e($g) ?></td><td><?= e($q) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <p class="fine" style="margin-top:16px">Questions about any document? Call <a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a> or email <a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a>.</p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
