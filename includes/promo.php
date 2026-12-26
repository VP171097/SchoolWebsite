<?php
/** Welcome popup for the home page. Settings: config 'promo'. */
$pr = cfg('promo');
if (empty($pr['enabled'])) return;
$icons = [
  'book' => '<path d="M8 10c8-3 14-2 24 3v26C22 34 16 33 8 36z" fill="#fff"/><path d="M56 10c-8-3-14-2-24 3v26c10-5 16-6 24-3z" fill="#ffe8a8"/><path d="M32 13v26" stroke="#2f4bff" stroke-width="2"/><path d="M14 18c4-1 8-1 12 1M14 24c4-1 8-1 12 1M38 19c4-2 8-2 12-1M38 25c4-2 8-2 12-1" stroke="#9db0f5" stroke-width="2" fill="none" stroke-linecap="round"/>',
  'bus'  => '<rect x="6" y="14" width="52" height="28" rx="7" fill="#ffc233"/><rect x="11" y="19" width="12" height="10" rx="2" fill="#fff"/><rect x="26" y="19" width="12" height="10" rx="2" fill="#fff"/><rect x="41" y="19" width="12" height="10" rx="2" fill="#fff"/><circle cx="19" cy="44" r="6" fill="#101b3d"/><circle cx="45" cy="44" r="6" fill="#101b3d"/><circle cx="19" cy="44" r="2.4" fill="#fff"/><circle cx="45" cy="44" r="2.4" fill="#fff"/>',
  'gift' => '<rect x="10" y="26" width="44" height="26" rx="3" fill="#fff"/><rect x="7" y="18" width="50" height="10" rx="3" fill="#ffe8a8"/><rect x="29" y="18" width="6" height="34" fill="#ff5d73"/><path d="M32 18c-6-12-18-8-12-2 3 3 9 2 12 2zM32 18c6-12 18-8 12-2-3 3-9 2-12 2z" fill="#ffc233"/>',
  'family' => '<circle cx="20" cy="18" r="7" fill="#fff"/><circle cx="44" cy="18" r="7" fill="#ffe8a8"/><circle cx="32" cy="30" r="5" fill="#ffc233"/><path d="M8 50c0-11 6-17 12-17s12 6 12 17zM32 50c0-11 6-17 12-17s12 6 12 17z" fill="#fff"/><path d="M24 50c0-8 4-12 8-12s8 4 8 12z" fill="#ffc233"/>',
  'star' => '<path d="M32 6l7.6 15.4 17 2.5-12.3 12 2.9 16.9L32 44.8 16.8 52.8l2.9-16.9-12.3-12 17-2.5z" fill="#ffc233" stroke="#fff" stroke-width="2" stroke-linejoin="round"/>',
];
?>
<div class="promo" id="promo" hidden>
  <div class="promo-card" role="dialog" aria-modal="true" aria-labelledby="promo-h">
    <button class="promo-x" type="button" aria-label="Close" data-promo-close>&times;</button>
    <div class="promo-art" aria-hidden="true">
      <svg viewBox="0 0 400 150" preserveAspectRatio="xMidYMid slice">
        <rect width="400" height="150" fill="#2f4bff"/><circle cx="330" cy="38" r="22" fill="#ffc233"/><circle cx="60" cy="30" r="40" fill="#3f5bff"/>
        <path d="M0 150V112c60-22 130-22 200-6s130 6 200-14v58z" fill="#19b28a"/><path d="M0 150v-20c80-16 160-12 400 2v18z" fill="#139874"/>
        <g><rect x="140" y="62" width="120" height="58" fill="#fff"/><path d="M130 64l70-34 70 34z" fill="#ff5d73"/><rect x="190" y="88" width="20" height="32" fill="#2f4bff"/>
          <rect x="152" y="76" width="22" height="18" fill="#cfe0ff"/><rect x="226" y="76" width="22" height="18" fill="#cfe0ff"/><rect x="196" y="36" width="8" height="14" fill="#ffc233"/></g>
        <g fill="#ffc233"><circle cx="88" cy="108" r="8"/><circle cx="108" cy="112" r="8" fill="#ff5d73"/><circle cx="294" cy="110" r="8" fill="#fff"/><circle cx="314" cy="106" r="8" fill="#ffc233"/></g>
        <g fill="#101b3d"><rect x="83" y="116" width="10" height="20" rx="3"/><rect x="103" y="120" width="10" height="18" rx="3"/><rect x="289" y="118" width="10" height="20" rx="3"/><rect x="309" y="114" width="10" height="22" rx="3"/></g>
      </svg>
      <img class="promo-logo" src="<?= e($root ?? '') ?>assets/img/logo.png" alt="" width="56" height="56">
    </div>
    <div class="promo-body">
      <h2 id="promo-h"><?= e($pr['title']) ?></h2>
      <p class="promo-sub"><?= e(cfg('school.name')) ?>, <?= e(cfg('school.city')) ?> &middot; <?= e($pr['sub']) ?></p>
      <ul class="promo-offers">
        <?php foreach ($pr['offers'] as [$ic, $badge, $t, $d]): ?><li><svg viewBox="0 0 64 56" aria-hidden="true"><?= $icons[$ic] ?? $icons['star'] ?></svg><span><em class="promo-badge"><?= e($badge) ?></em><strong><?= e($t) ?></strong><small><?= e($d) ?></small></span></li><?php endforeach; ?>
      </ul>
      <a class="btn btn-sun btn-xl promo-cta" href="<?= e($root ?? '') ?>portal/signup.php">Apply now</a>
      <button class="promo-later" type="button" data-promo-close>Maybe later</button>
    </div>
  </div>
</div>
