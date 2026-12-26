<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Mandatory public disclosure | VPS Global School, Noida', 'desc' => 'Public disclosure documents of VPS Global School, Noida.', 'path' => 'mandatory-disclosure.php', 'nav' => ''];
// Drop PDFs into /doc/disclosure/ using these file names and the links switch on automatically.
$rows = [
    ['General information',               'general-information.pdf'],
    ['Documents and information',         'documents-and-information.pdf'],
    ['Academic results',                  'academic-results.pdf'],
    ['Staff (teaching)',                  'staff-teaching.pdf'],
    ['School infrastructure',             'school-infrastructure.pdf'],
];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap"><h1>Mandatory public disclosure</h1><p>Official information about the school, kept in one place so parents can check it any time.</p></div>
</section>
<section class="section" style="padding-top:24px">
  <div class="wrap">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>Section</th><th>Document</th></tr></thead>
        <tbody>
        <?php foreach ($rows as [$label, $file]): $path = 'doc/disclosure/' . $file; ?>
          <tr><td><?= e($label) ?></td>
              <td><?php if (is_file(__DIR__ . '/' . $path)): ?><a href="<?= e($path) ?>">Download PDF</a><?php else: ?><span class="tag">To be published</span><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="fine" style="margin-top:16px">Questions about any document? Call <a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a> or email <a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a>.</p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
