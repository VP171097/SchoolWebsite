<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$content = require __DIR__ . '/includes/content.php';
$page = [
    'title' => 'VPS Global School, Noida | Admissions, campus and parent app',
    'desc'  => 'VPS Global School in Sector 63A, Noida. Active learning, practical skills and care for the whole child. Book a campus visit or start your child\'s admission online.',
    'path'  => '',
    'nav'   => 'home',
];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <h1>Every day at VPS starts with a reason to look forward to it</h1>
      <p class="lead">A new school in Sector 63A, Noida, built around active learning, practical skills and care for the whole child.</p>
      <div class="cta-row">
        <a class="btn btn-primary" href="#visit">Book a school visit</a>
        <a class="btn btn-ghost" href="admission.php">See how admission works</a>
      </div>
      <ul class="quick">
        <li><svg class="ic"><use href="#i-clock"/></svg><span>Mon to Sat<br><b>7:30 am to 2:00 pm</b></span></li>
        <li><svg class="ic"><use href="#i-pin"/></svg><span>FNG Road<br><b>Sector 63A, Noida</b></span></li>
        <li><svg class="ic"><use href="#i-phone"/></svg><span>Call the office<br><b><a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a></b></span></li>
      </ul>
    </div>

    <div class="hero-stage" id="stage" data-day='<?= e(json_encode($content['day'])) ?>'>
      <div class="scene-frame">
        <?php require __DIR__ . '/includes/scene.php'; ?>
      </div>
      <div class="day-card">
        <div class="day-top">
          <output class="day-time" id="dayTime" aria-live="off">7:30 am</output>
          <h2 class="day-title" id="dayTitle">Gates open</h2>
        </div>
        <p class="day-text" id="dayText">Children arrive, and the day starts with a calm walk to class.</p>
        <label class="slider-label" for="dayRange">Drag to move through a school day</label>
        <input id="dayRange" class="day-range" type="range" min="0" max="390" step="5" value="0" aria-describedby="dayText">
        <div class="ticks" aria-hidden="true"><span>7:30</span><span>10:30</span><span>2:00</span></div>
      </div>
    </div>
  </div>
</section>

<!-- Pillars -->
<section class="apply-band" aria-labelledby="apply-h">
  <div class="wrap apply-in">
    <div><h2 id="apply-h">Admissions are open for <?= e(cfg('portal.admission_sessions')) ?></h2>
      <p>Register with your mobile number, fill in the application, upload documents and pay the admission fee online. Save and finish later.</p></div>
    <div class="apply-cta"><a class="btn btn-sun btn-xl" href="portal/signup.php">Apply now</a><a class="apply-dl" href="assets/downloads/VPS-Global-School-Admission-Form.pdf" download>Or download the admission form</a></div>
  </div>
</section>

<!-- Introduction video (hosted on the school's existing site; nothing downloads until Play is pressed) -->
<section class="section intro-video" aria-labelledby="video-h">
  <div class="wrap">
    <div class="split-head">
      <h2 id="video-h">Take a look inside VPS Global School</h2>
      <p>A short film about our campus, our classrooms and our children.</p>
    </div>
    <figure class="video-frame">
      <video controls playsinline preload="none" poster="assets/img/intro-poster.jpg" aria-label="VPS Global School introduction video">
        <source src="https://www.vpsglobalschool.com/video/vpsintroduction.mov" type="video/mp4">
        <source src="https://www.vpsglobalschool.com/video/vpsintroduction.mov" type="video/quicktime">
        Your browser cannot play this video here. <a href="https://www.vpsglobalschool.com/video/vpsintroduction.mov">Open the video</a>.
      </video>
    </figure>
  </div>
</section>

<section class="section pillars" id="learning">
  <div class="wrap">
    <div class="split-head">
      <h2>Learning that children can feel, not just memorise</h2>
      <p>Four ideas shape every classroom, timetable and activity at VPS.</p>
    </div>
    <div class="pillar-grid">
      <?php foreach ($content['pillars'] as $i => [$ic, $t, $d, $col]): ?>
        <article class="pillar p<?= $i ?>" style="--c:<?= $col ?>">
          <span class="blob"><svg class="ic"><use href="#<?= $ic ?>"/></svg></span>
          <h3><?= e($t) ?></h3>
          <p><?= e($d) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Campus bento -->
<section class="section tint" id="campus">
  <div class="wrap">
    <div class="split-head">
      <h2>A campus made for curious children</h2>
      <p>Spaces where children read, make, play and perform. See them for yourself on a visit.</p>
    </div>
    <div class="bento">
      <?php foreach ($content['spaces'] as $i => [$ic, $t, $d, $cls]): ?>
        <article class="tile t<?= $i ?> <?= e($cls) ?>">
          <svg class="ic big"><use href="#<?= $ic ?>"/></svg>
          <h3><?= e($t) ?></h3>
          <p><?= e($d) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="note-line">Photo tour coming soon. <a href="gallery.php">Open the gallery</a>.</p>
  </div>
</section>

<!-- Admission journey -->
<section class="section ink" id="admission">
  <div class="wrap">
    <div class="split-head">
      <h2>Six steps from first call to first day</h2>
      <p>The admissions team stays with you through each one. Most families finish registration in a single visit.</p>
    </div>
    <ol class="steps">
      <?php foreach ($content['steps'] as $i => [$t, $d]): ?>
        <li class="step">
          <span class="step-n"><?= $i + 1 ?></span>
          <h3><?= e($t) ?></h3>
          <p><?= e($d) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
    <div class="cta-row center">
      <a class="btn btn-sun" href="admission.php#enquire">Start with an enquiry</a>
      <a class="btn btn-ghost" href="portal/signup.php">Apply online</a>
    </div>
  </div>
</section>

<!-- Parent app preview -->
<section class="section" id="app">
  <div class="wrap app-grid">
    <div class="app-copy">
      <h2>Your child's school day, in your pocket</h2>
      <p>A parent app is planned so you never have to wait for a diary note. Tap through the screens to see what it will do.</p>
      <ul class="ticks-list">
        <li><svg class="ic"><use href="#i-check"/></svg>Attendance alerts the moment your child is marked present or absent</li>
        <li><svg class="ic"><use href="#i-check"/></svg>Homework, timetable and results in one place</li>
        <li><svg class="ic"><use href="#i-check"/></svg>Pay fees by UPI and download the receipt</li>
        <li><svg class="ic"><use href="#i-check"/></svg>School notices that reach you on WhatsApp too</li>
      </ul>
      <p class="fine">Preview with sample data. The app is not live yet.</p>
    </div>

    <div class="phone-wrap">
      <div class="phone" id="phone" data-screen="home">
        <div class="notch"></div>
        <div class="screens">
          <section class="screen s-home" data-s="home">
            <p class="hi">Good morning</p>
            <h3>Aarav, Class 3</h3>
            <div class="chip ok"><span class="dot"></span>Present today, 7:42 am</div>
            <div class="card-row">
              <div class="mini"><b>2</b><span>homework due</span></div>
              <div class="mini"><b>94%</b><span>attendance</span></div>
            </div>
            <div class="note"><b>Notice</b><span>Parent-teacher meeting on Saturday</span></div>
          </section>
          <section class="screen" data-s="learn">
            <h3>This week</h3>
            <ul class="list">
              <li><i style="--c:#2f4bff"></i><div><b>English</b><span>Write five lines about your day</span></div></li>
              <li><i style="--c:#19b28a"></i><div><b>Maths</b><span>Tables of 6 and 7</span></div></li>
              <li><i style="--c:#ff5d73"></i><div><b>EVS</b><span>Bring one leaf for Monday</span></div></li>
            </ul>
          </section>
          <section class="screen" data-s="fees">
            <h3>Fees</h3>
            <div class="due"><span>Next instalment</span><b>Due soon</b></div>
            <button class="pay" type="button" tabindex="-1">Pay with UPI</button>
            <ul class="list"><li><i style="--c:#19b28a"></i><div><b>Last payment</b><span>Receipt ready to download</span></div></li></ul>
          </section>
          <section class="screen" data-s="msg">
            <h3>Messages</h3>
            <ul class="list">
              <li><i style="--c:#ffc233"></i><div><b>Class teacher</b><span>Aarav read aloud very well today.</span></div></li>
              <li><i style="--c:#2f4bff"></i><div><b>School office</b><span>Holiday notice for next week.</span></div></li>
            </ul>
          </section>
          <section class="screen" data-s="more">
            <h3>More</h3>
            <ul class="list">
              <li><i style="--c:#2f4bff"></i><div><b>Bus tracking</b><span>See where the bus is</span></div></li>
              <li><i style="--c:#19b28a"></i><div><b>Events calendar</b><span>Holidays and exam dates</span></div></li>
              <li><i style="--c:#ff5d73"></i><div><b>Leave request</b><span>Tell the teacher in two taps</span></div></li>
            </ul>
          </section>
        </div>
        <div class="tabbar" role="tablist" aria-label="Parent app preview screens">
          <?php foreach (['home' => ['i-heart','Home'], 'learn' => ['i-book','Learn'], 'fees' => ['i-chart','Fees'], 'msg' => ['i-mail','Chat'], 'more' => ['i-menu','More']] as $k => [$ic,$l]): ?>
            <button type="button" role="tab" data-go="<?= $k ?>" aria-selected="<?= $k === 'home' ? 'true' : 'false' ?>"><svg class="ic"><use href="#<?= $ic ?>"/></svg><span><?= $l ?></span></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Leadership & life -->
<section class="section tint" id="people">
  <div class="wrap">
    <div class="split-head">
      <h2>The people behind the school</h2>
      <p>Meet the leadership team. A message from each will be added here.</p>
    </div>
    <div class="leaders">
      <?php foreach ($content['leaders'] as [$n, $r, $ini, $col]): ?>
        <figure class="leader" style="--c:<?= $col ?>">
          <span class="avatar" aria-hidden="true"><?= e($ini) ?></span>
          <figcaption><strong><?= e($n) ?></strong><span><?= e($r) ?></span></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>

    <h3 class="sub">Life at VPS through the year</h3>
    <div class="events">
      <?php foreach ($content['events'] as $i => [$t, $d]): ?>
        <article class="event ev<?= $i ?>"><h4><?= e($t) ?></h4><p><?= e($d) ?></p></article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="section" id="testimonials">
  <div class="wrap">
    <h2 style="max-width:22ch">What parents say about our school</h2>
    <div class="tgrid" style="margin-top:24px">
      <?php $sd = require __DIR__ . '/includes/school-data.php'; foreach (array_slice($sd['testimonials'], 0, 3) as [$n, $q]): ?>
        <figure><blockquote>&ldquo;<?= e($q) ?>&rdquo;</blockquote><figcaption><span class="ini"><?= e(strtoupper($n[0])) ?></span><span><strong><?= e($n) ?></strong><small>Parent</small></span></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section" id="faq">
  <div class="wrap faq-wrap">
    <h2>Questions parents ask first</h2>
    <div class="faq">
      <?php foreach ($content['faq'] as [$q, $a]): ?>
        <details><summary><?= e($q) ?><svg class="ic chev"><use href="#i-down"/></svg></summary><p><?= e($a) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Visit -->
<section class="section visit" id="visit">
  <div class="wrap visit-grid">
    <div class="visit-copy">
      <h2>Come and see a school day for yourself</h2>
      <p>Choose a date and tell us about your child. The office will call to confirm a time, usually within one working day.</p>
      <address class="contact-list">
        <p><svg class="ic"><use href="#i-pin"/></svg><span><?= e(cfg('school.address')) ?></span></p>
        <p><svg class="ic"><use href="#i-phone"/></svg><a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a></p>
        <p><svg class="ic"><use href="#i-mail"/></svg><a href="mailto:<?= e(cfg('school.email')) ?>"><?= e(cfg('school.email')) ?></a></p>
        <p><svg class="ic"><use href="#i-clock"/></svg><span><?= e(cfg('school.hours')) ?></span></p>
      </address>
    </div>
    <div class="form-card">
      <?php $formId = 'enquiry-home'; require __DIR__ . '/includes/enquiry-form.php'; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/promo.php'; require __DIR__ . '/includes/footer.php'; ?>
