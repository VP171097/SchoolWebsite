<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
require __DIR__ . '/../includes/portal-layout.php';
start_session();
if (current_guardian()) { header('Location: ./'); exit; }

$next = (string)($_GET['next'] ?? $_POST['next'] ?? './');
if (!preg_match('/^(?:[a-z\-]+\.php(?:\?[\w=&%\-]*)?|\.\/)$/', $next)) $next = './';
$step = !empty($_SESSION['otp_mobile']) ? 'code' : 'mobile';
$err = ''; $demo = null; $unknown = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) { $err = 'This page expired. Please try again.'; }
    elseif (($_POST['action'] ?? '') === 'send') {
        $m = preg_replace('/\D+/', '', (string)($_POST['mobile'] ?? ''));
        $m = preg_replace('/^(91|0)(?=\d{10}$)/', '', $m);
        if (!preg_match('/^[6-9]\d{9}$/', $m)) { $err = 'Enter a 10-digit mobile number.'; }
        else {
            if (!one('SELECT 1 FROM guardians WHERE mobile = ?', [$m])) { $err = 'We could not find an account for this number. Register first to start an application.'; $unknown = true; }
            else {
                $r = otp_send($m);
                if ($r['ok']) { $_SESSION['otp_mobile'] = $m; $demo = $r['demo_code'] ?? null; $step = 'code'; }
                else $err = $r['error'];
            }
        }
    } elseif (($_POST['action'] ?? '') === 'verify' && !empty($_SESSION['otp_mobile'])) {
        $code = preg_replace('/\D+/', '', (string)($_POST['code'] ?? ''));
        if (otp_verify($_SESSION['otp_mobile'], $code)) {
            $mobile = $_SESSION['otp_mobile']; $name = '';
            unset($_SESSION['otp_mobile']);
            guardian_login($mobile, $name);
            header('Location: ' . $next); exit;
        }
        $err = 'That code is not correct or has expired. Check the SMS or ask for a new code.'; $step = 'code';
    } elseif (($_POST['action'] ?? '') === 'change') { unset($_SESSION['otp_mobile']); $step = 'mobile'; }
}
$page = portal_open('Parent login', null);
?>
<section class="section p-login">
  <div class="wrap narrow">
    <div class="p-card login-card">
      <h1>Parent login</h1>
      <?php if ($step === 'mobile'): ?>
        <p class="sub-p">Enter the mobile number you gave the school. We will send a code by SMS. No password needed.</p>
        <form method="post" class="stack" novalidate>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="send"><input type="hidden" name="next" value="<?= e($next) ?>">
          <div class="field"><label for="m">Mobile number</label>
            <input id="m" name="mobile" type="tel" inputmode="numeric" autocomplete="tel-national" placeholder="10-digit number" required autofocus></div>
          <?php if ($err): ?><p class="alert bad" role="alert"><?= e($err) ?><?php if ($unknown): ?> <a href="signup.php">Register now</a><?php endif; ?></p><?php endif; ?>
          <button class="btn btn-primary" type="submit">Send code</button>
        </form>
      <?php else: ?>
        <p class="sub-p">We sent a 6-digit code to <strong><?= e($_SESSION['otp_mobile']) ?></strong>.</p>
        <?php if ($demo || (cfg('portal.demo_mode') && $step === 'code')): ?>
          <p class="alert info">Demo mode: your code is <strong><?= e($demo ?? '123456') ?></strong>. A real school would send this by SMS.</p>
        <?php endif; ?>
        <form method="post" class="stack" novalidate>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="verify"><input type="hidden" name="next" value="<?= e($next) ?>">
          <div class="field"><label for="c">6-digit code</label>
            <input id="c" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus class="code-in"></div>
          <?php if ($err): ?><p class="alert bad" role="alert"><?= e($err) ?></p><?php endif; ?>
          <button class="btn btn-primary" type="submit">Sign in</button>
        </form>
        <form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="change"><button class="link-btn" type="submit">Use a different number</button></form>
      <?php endif; ?>
      <?php if (cfg('portal.demo_mode')): ?>
        <div class="demo-box"><strong>Demo accounts</strong> (code 123456)
          <ul><li>9000000001 Rahul Verma: enrolled child with a fee due, plus a seat offer</li><li>9000000002 Priya Singh: unfinished application</li><li>9000000003 Amit Sharma: submitted application</li><li>9000000004 Neha Gupta: one under review, one enrolled</li></ul>
          <p style="margin:8px 0 0">School staff accounts are listed on the <a href="../admin/" target="_blank" rel="noopener">school login</a> page.</p></div>
      <?php endif; ?>
      <p class="fine">New to the school? <a href="signup.php">Register and apply</a>. School staff? <a href="../admin/" target="_blank" rel="noopener">School login</a>. Need help? Call <a href="tel:+91<?= e(cfg('school.phone')) ?>"><?= e(cfg('school.phone')) ?></a>.</p>
    </div>
  </div>
</section>
<?php portal_close($page);
