<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
require __DIR__ . '/../includes/portal-layout.php';
start_session();
if (current_guardian()) { header('Location: apply.php?new=1'); exit; }

$step = !empty($_SESSION['reg_mobile']) ? 'code' : 'details';
$err = ''; $demo = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if (!csrf_ok($_POST['csrf'] ?? null)) { $err = 'This page expired. Please try again.'; }
    elseif ($act === 'send') {
        $m = preg_replace('/^(91|0)(?=\d{10}$)/', '', preg_replace('/\D+/', '', (string)($_POST['mobile'] ?? '')));
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 80);
        if (mb_strlen($name) < 2) $err = 'Enter your name.';
        elseif (!preg_match('/^[6-9]\d{9}$/', $m)) $err = 'Enter a 10-digit mobile number.';
        elseif (empty($_POST['agree'])) $err = 'Please tick the box to agree to the privacy policy.';
        else {
            $r = otp_send($m);
            if ($r['ok']) { $_SESSION['reg_mobile'] = $m; $_SESSION['reg_name'] = $name; $demo = $r['demo_code'] ?? null; $step = 'code'; } else $err = $r['error'];
        }
    } elseif ($act === 'verify' && !empty($_SESSION['reg_mobile'])) {
        if (otp_verify($_SESSION['reg_mobile'], preg_replace('/\D+/', '', (string)($_POST['code'] ?? '')))) {
            $m = $_SESSION['reg_mobile']; $name = $_SESSION['reg_name'] ?? '';
            unset($_SESSION['reg_mobile'], $_SESSION['reg_name']);
            $existing = one('SELECT id FROM guardians WHERE mobile = ?', [$m]);
            guardian_login($m, $name);
            header('Location: ' . ($existing ? './?msg=welcomeback' : 'apply.php?new=1')); exit;
        }
        $err = 'That code is not correct or has expired.'; $step = 'code';
    } elseif ($act === 'change') { unset($_SESSION['reg_mobile'], $_SESSION['reg_name']); $step = 'details'; }
}
$page = portal_open('Register', null);
?>
<section class="section p-login"><div class="wrap narrow">
  <div class="p-card login-card">
    <h1>Register to apply</h1>
    <?php if ($step === 'details'): ?>
      <p class="sub-p">Step 1 of 2. Tell us who you are. Then you can fill in your child's application and save it to finish later.</p>
      <form method="post" class="stack" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="send">
        <div class="field"><label for="n">Your name</label><input id="n" name="name" autocomplete="name" maxlength="80" required autofocus value="<?= e((string)($_POST['name'] ?? '')) ?>"></div>
        <div class="field"><label for="m">Mobile number</label><input id="m" name="mobile" type="tel" inputmode="numeric" autocomplete="tel-national" placeholder="10-digit number" required value="<?= e((string)($_POST['mobile'] ?? '')) ?>"></div>
        <label class="check"><input type="checkbox" name="agree" value="1"> <span>I agree to the <a href="../privacy.php" target="_blank" rel="noopener">privacy policy</a>. The school may contact me about this application.</span></label>
        <?php if ($err): ?><p class="alert bad" role="alert"><?= e($err) ?></p><?php endif; ?>
        <button class="btn btn-primary" type="submit">Send code</button>
      </form>
    <?php else: ?>
      <p class="sub-p">Step 2 of 2. We sent a 6-digit code to <strong><?= e($_SESSION['reg_mobile']) ?></strong>.</p>
      <?php if (cfg('portal.demo_mode')): ?><p class="alert info">Demo mode: your code is <strong><?= e($demo ?? '123456') ?></strong>. A real school would send this by SMS.</p><?php endif; ?>
      <form method="post" class="stack" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="verify">
        <div class="field"><label for="c">6-digit code</label><input id="c" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus class="code-in"></div>
        <?php if ($err): ?><p class="alert bad" role="alert"><?= e($err) ?></p><?php endif; ?>
        <button class="btn btn-primary" type="submit">Verify and start application</button>
      </form>
      <form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="change"><button class="link-btn" type="submit">Use a different number</button></form>
    <?php endif; ?>
    <p class="fine">Already registered? <a href="login.php" target="_blank" rel="noopener">Parent login</a>. Need help? Call <a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a>.</p>
  </div>
  <div class="p-card dl-card">
    <svg class="ic" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11m0 0l-4-4m4 4l4-4M5 20h14"/></svg>
    <div><h2>Prefer paper? Visit the school with the form</h2>
    <p>You can also download the admission form, fill it in and bring it to the school office with the documents listed on page 2 (Annexure-1). The office is open Monday to Saturday, 7:30 am to 2:00 pm.</p>
    <p><a class="btn btn-ghost" href="../assets/downloads/VPS-Global-School-Admission-Form.pdf" download>Download admission form (PDF)</a></p></div>
  </div>
</div></section>
<?php portal_close($page);
