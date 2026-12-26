<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$content = require __DIR__ . '/includes/content.php';
$page = ['title' => 'Admission | VPS Global School, Noida', 'desc' => 'How admission works at VPS Global School, Noida: six simple steps, the documents you need and an online enquiry form.', 'path' => 'admission.php', 'nav' => 'admission'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="wrap">
    <h1>Admission process</h1>
    <p>Every child&rsquo;s learning journey begins with an opportunity. At our school, we don&rsquo;t just look at marks. We value passion, curiosity, and the willingness to learn. Our admission process focuses on identifying potential and providing a strong foundation where students can develop confidence, skills, and character for a brighter future.</p>
    <p style="margin-top:22px"><a class="btn btn-sun btn-xl" href="portal/signup.php">Apply now</a> <a class="btn btn-ghost btn-xl" href="assets/downloads/VPS-Global-School-Admission-Form.pdf" download>Admission form (PDF)</a></p>
    <p class="fine" style="margin-top:12px">Admissions are open for <?= e(cfg('portal.admission_sessions')) ?>. You can also visit the school with the downloaded, filled form.</p>
  </div>
</section>

<section class="section" style="padding-top:24px">
  <div class="wrap two-col">
    <div>
      <h2>Our admission process</h2>
      <p style="max-width:56ch">Our admission process includes application submission, document verification, and a basic interaction to understand each child&rsquo;s potential and ensure the right learning environment.</p>
      <ol class="timeline">
        <?php foreach ($content['steps'] as $i => [$t, $d]): ?>
          <li><span class="n"><?= $i + 1 ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div>
      <h2>Documents to keep ready</h2>
      <ul class="doc-list">
        <?php foreach ($content['documents'] as $d): ?>
          <li><svg class="ic"><use href="#i-check"/></svg><span><?= e($d) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p><a class="btn btn-ghost" href="assets/downloads/VPS-Global-School-Admission-Form.pdf" download>Download the admission form (PDF)</a><br><span class="fine">Two pages: the form, and Annexure-1 listing the documents to bring. You can fill it in and hand it in at the school office.</span></p>
      <p class="fine">Ready to apply? <a href="portal/signup.php">Register and start the online application</a>. You only need your mobile number, can save and finish later, and pay the admission fee online once a seat is offered.</p>
    </div>
  </div>
</section>

<section class="section" style="padding:0 0 40px"><div class="wrap"><div class="cta-row">
  <a class="btn btn-sun btn-xl" href="portal/signup.php">Apply now</a>
  <a class="btn btn-ghost btn-xl" href="assets/downloads/VPS-Global-School-Admission-Form.pdf" download>Admission form</a>
  <a class="btn btn-ghost btn-xl" href="contact.php">Contact</a></div></div></section>

<section class="section visit" id="enquire">
  <div class="wrap visit-grid">
    <div class="visit-copy">
      <h2>Send an enquiry</h2>
      <p>Tell us about your child. We will call within one working day to answer questions, share the fee structure and fix a campus visit.</p>
      <address class="contact-list">
        <p><svg class="ic"><use href="#i-phone"/></svg><a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a></p>
        <p><svg class="ic"><use href="#i-clock"/></svg><span><?= e(cfg('school.hours')) ?></span></p>
      </address>
    </div>
    <div class="form-card"><?php $formId = 'enquiry-adm'; require __DIR__ . '/includes/enquiry-form.php'; ?></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
