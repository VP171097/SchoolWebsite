<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
start_session();
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');

if (isset($_GET['logout'])) { staff_logout(); header('Location: ./'); exit; }
if ($u = staff_user()) { header('Location: ' . (STAFF_HOME[$u['role']] ?? 'reports.php')); exit; }

$err = '';
if (($_POST['action'] ?? '') === 'login') {
    if (!csrf_ok($_POST['csrf'] ?? null)) $err = 'This page expired. Please try again.';
    else { $err = staff_login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? '')) ?? ''; if ($err === '') { header('Location: ./'); exit; } }
}
$demo = (bool)cfg('portal.demo_mode');
$page = ['title' => 'School login | ' . cfg('school.name'), 'desc' => 'Staff sign in', 'path' => 'admin/', 'nav' => '', 'root' => '../', 'noindex' => true];
require __DIR__ . '/../includes/head.php';
require __DIR__ . '/../includes/header.php';
?>
<section class="section p-login"><div class="wrap narrow">
  <div class="p-card login-card">
    <h1>School login</h1>
    <p class="sub-p">For teachers, office staff, the principal and management.</p>
    <form method="post" class="stack" novalidate>
      <input type="hidden" name="action" value="login"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="field"><label for="em">Email</label><input id="em" name="email" type="email" autocomplete="username" required autofocus value="<?= e((string)($_POST['email'] ?? '')) ?>"></div>
      <div class="field"><label for="pw">Password</label><input id="pw" name="password" type="password" autocomplete="current-password" required></div>
      <?php if ($err): ?><p class="alert bad" role="alert"><?= e($err) ?></p><?php endif; ?>
      <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
    <?php if ($demo): ?>
      <div class="demo-box"><strong>Demo staff accounts</strong> (password demo123)
        <ul><li>admin@vps.demo: Office administrator (everything, plus staff accounts)</li><li>admissions@vps.demo: Admissions officer</li><li>accounts@vps.demo: Accountant</li><li>principal@vps.demo: Principal (view only)</li><li>management@vps.demo: Management (reports only)</li><li>Teachers: anita@ (Class 3), rakesh@ (Class 1 and 2), meena@ (Class 6 and 7, absent today), suman@ (Nursery to UKG), all @vps.demo</li></ul></div>
    <?php endif; ?>
    <p class="fine">Forgot your password? Ask the office administrator to reset it. <a href="../login.php">Back to login options</a></p>
  </div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php';
