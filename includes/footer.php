</main>
<?php $root = $page['root'] ?? ''; ?>
<footer class="site-footer">
  <div class="wrap foot-grid">
    <div class="foot-brand">
      <a class="brand brand-light" href="<?= $root ?: './' ?>"><svg class="mark" viewBox="0 0 48 48" aria-hidden="true"><rect width="48" height="48" rx="14" fill="#ffc233"/><circle cx="31" cy="15" r="7" fill="#101b3d"/><path d="M9 34c5-5 10-5 15 0 5-5 10-5 15 0v5c-5-5-10-5-15 0-5-5-10-5-15 0z" fill="#101b3d"/><path d="M9 26c5-4 10-4 15 0 5-4 10-4 15 0v4c-5-4-10-4-15 0-5-4-10-4-15 0z" fill="#101b3d" opacity=".55"/></svg><span class="brand-text"><strong><?= e(cfg('school.name')) ?></strong></span></a>
      <p><?= e(cfg('school.tagline')) ?>.</p>
      <?php if (cfg('school.affiliation')): ?><p class="fine"><?= e(cfg('school.affiliation')) ?></p><?php endif; ?>
      <div class="social">
        <?php foreach (['youtube' => 'i-yt', 'instagram' => 'i-ig', 'facebook' => 'i-fb'] as $k => $ic): if (cfg("school.social.$k")): ?>
          <a href="<?= e(cfg("school.social.$k")) ?>" rel="noopener" target="_blank" aria-label="<?= ucfirst($k) ?>"><svg class="ic"><use href="#<?= $ic ?>"/></svg></a>
        <?php endif; endforeach; ?>
      </div>
    </div>
    <div>
      <h2>School</h2>
      <ul>
        <li><a href="<?= $root ?>admission.php">Admission</a></li>
        <li><a href="<?= $root ?>gallery.php">Gallery</a></li>
        <li><a href="<?= $root ?>mandatory-disclosure.php">Mandatory disclosure</a></li>
        <li><a href="<?= $root ?>contact.php">Contact</a></li>
      </ul>
    </div>
    <div>
      <h2>Policies</h2>
      <ul>
        <li><a href="<?= $root ?>privacy.php">Privacy policy</a></li>
        <li><a href="<?= $root ?>terms.php">Terms and conditions</a></li>
        <li><a href="<?= $root ?>refund.php">Refund policy</a></li>
      </ul>
    </div>
    <address>
      <h2>Visit or call</h2>
      <p><?= e(cfg('school.address')) ?></p>
      <p><a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a><br><a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a></p>
      <p><?= e(cfg('school.hours')) ?></p>
    </address>
  </div>
  <div class="wrap foot-base"><p>&copy; <?= date('Y') ?> <?= e(cfg('school.name')) ?>. All rights reserved.</p></div>
</footer>

<a class="wa-float" href="https://wa.me/<?= e(cfg('school.whatsapp')) ?>?text=<?= rawurlencode('Hello, I would like to know about admission at ' . cfg('school.name') . '.') ?>" target="_blank" rel="noopener" aria-label="Chat with the school on WhatsApp">
  <svg class="ic"><use href="#i-wa"/></svg><span>Chat on WhatsApp</span>
</a>

<script src="<?= $root ?>assets/js/app.js?v=1" defer></script>
</body>
</html>
