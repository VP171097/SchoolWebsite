<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Contact and directions | VPS Global School, Noida', 'desc' => 'Find VPS Global School on FNG Road, Sector 63A, Noida. Phone, email, hours and a map.', 'path' => 'contact.php', 'nav' => 'contact'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
$q = rawurlencode(cfg('school.maps_query'));
?>
<section class="page-hero">
  <div class="wrap"><h1>Visit us in Sector 63A</h1><p>Call, message on WhatsApp or drop in during school hours. We are happy to show you around.</p></div>
</section>
<section class="section" style="padding-top:24px">
  <div class="wrap two-col">
    <div>
      <address class="contact-list" style="margin-top:0">
        <p><svg class="ic"><use href="#i-pin"/></svg><span><?= e(cfg('school.address')) ?></span></p>
        <p><svg class="ic"><use href="#i-phone"/></svg><a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a></p>
        <p><svg class="ic"><use href="#i-wa"/></svg><a href="https://wa.me/<?= e(cfg('school.whatsapp')) ?>" target="_blank" rel="noopener">Message on WhatsApp</a></p>
        <p><svg class="ic"><use href="#i-mail"/></svg><a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a></p>
        <p><svg class="ic"><use href="#i-clock"/></svg><span><?= e(cfg('school.hours')) ?></span></p>
      </address>
      <p style="margin-top:24px"><a class="btn btn-ghost" href="<?= e(cfg('school.maps_link')) ?>" target="_blank" rel="noopener">Get directions in Google Maps</a></p>
    </div>
    <iframe class="map" title="Map showing VPS Global School" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=<?= rawurlencode(cfg('school.maps_latlng')) ?>&z=17&output=embed"></iframe>
  </div>
</section>
<section class="section visit" id="enquire">
  <div class="wrap visit-grid">
    <div class="visit-copy"><h2>Prefer us to call you?</h2><p>Leave your number and the class you are looking at. We will call you back, usually within one working day.</p></div>
    <div class="form-card"><?php $formId = 'enquiry-contact'; require __DIR__ . '/includes/enquiry-form.php'; ?></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
