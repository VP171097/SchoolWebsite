</main>
<?php $root = $page['root'] ?? ''; $loginFlow = in_array($page['path'] ?? '', ['login.php', 'admin/'], true) || str_starts_with((string)($page['path'] ?? ''), 'portal/'); $tab = $loginFlow ? '' : ' target="_blank" rel="noopener"'; ?>
<section class="join-band">
  <div class="wrap join-in"><div><h2>Join our school community today!</h2><p>Start your academic journey and discover the skills, confidence and values within you.</p></div>
    <a class="btn btn-sun btn-lg" href="<?= $root ?>portal/signup.php">Start your journey</a></div>
</section>
<footer class="site-footer">
  <div class="wrap foot-grid">
    <div class="foot-brand">
      <a class="brand brand-light" href="<?= $root ?: './' ?>"><img class="mark" src="<?= $root ?>assets/img/logo.png" width="46" height="46" alt=""><span class="brand-text"><strong><?= e(cfg('school.name')) ?></strong></span></a>
      <p>Aims at quality education and pursuit of excellence in all fields and in life itself, to inspire students to be morally upright and possess qualities of integrity, truthfulness and honesty.</p>
      <div class="social">
        <?php foreach (['youtube' => 'i-yt', 'instagram' => 'i-ig', 'facebook' => 'i-fb'] as $k => $ic): if (cfg("school.social.$k")): ?>
          <a href="<?= e(cfg("school.social.$k")) ?>" rel="noopener" target="_blank" aria-label="<?= ucfirst($k) ?>"><svg class="ic"><use href="#<?= $ic ?>"/></svg></a>
        <?php endif; endforeach; ?>
      </div>
    </div>
    <div>
      <h2>Quick links</h2>
      <ul>
        <li><a href="<?= $root ?>./">Home</a></li>
        <li><a href="<?= $root ?>about.php">About us</a></li>
        <li><a href="<?= $root ?>contact.php">Contact us</a></li>
        <li><a href="<?= $root ?>terms.php">Terms &amp; Conditions</a></li>
        <li><a href="<?= $root ?>privacy.php">Privacy Policy</a></li>
        <li><a href="<?= $root ?>refund.php">Refund Policy</a></li>
        <li><a href="<?= $root ?>admin/"<?= $tab ?>>School staff login</a></li>
      </ul>
    </div>
    <div>
      <h2>School hours</h2>
      <ul class="hours"><li><span>Monday to Friday</span> 7:30 to 14:00</li><li><span>Saturday</span> 7:30 to 14:00</li><li><span>Sunday</span> Closed</li></ul>
    </div>
    <address>
      <h2>Contact information</h2>
      <p><strong>Phone</strong><br><a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a></p>
      <p><strong>Email</strong><br><a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a></p>
      <p><strong>Address</strong><br><?= e(cfg('school.address')) ?></p>
      <p><a class="btn btn-ghost-light" href="<?= $root ?>admin/"<?= $tab ?>>School staff login</a> <a class="btn btn-ghost-light" href="<?= $root ?>portal/login.php"<?= $tab ?>>Parent login</a></p>
    </address>
  </div>
  <div class="wrap foot-base"><p>&copy; 2025 to <?= date('Y') ?> <?= e(cfg('school.name')) ?>. All rights reserved. </p></div>
</footer>

<a class="wa-float" href="https://wa.me/<?= e(cfg('school.whatsapp')) ?>?text=<?= rawurlencode('Hello, I would like to know about admission at ' . cfg('school.name') . '.') ?>" target="_blank" rel="noopener" aria-label="Chat with the school on WhatsApp">
  <svg class="ic"><use href="#i-wa"/></svg><span>Chat on WhatsApp</span>
</a>

<script src="<?= $root ?>assets/js/app.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/app.js') ?>" defer></script>
</body>
</html>
