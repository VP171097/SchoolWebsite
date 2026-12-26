<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Login | VPS Global School, Noida', 'desc' => 'Parents and school staff sign in here. New families can register to start an admission.', 'path' => 'login.php', 'nav' => 'login'];
require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
?>
<section class="section p-section">
  <div class="wrap p-wrap">
    <h1 class="p-title">Login</h1>
    <p class="sub-p" style="margin-top:-8px">Choose how you want to continue.</p>
    <div class="choose">
      <a class="p-card choice" href="portal/login.php" target="_blank" rel="noopener">
        <span class="choice-ic" aria-hidden="true"><svg class="ic"><use href="#i-heart"/></svg></span>
        <h2>Parent login</h2><p>See your child's fees and receipts, track an application, and pay online. Sign in with your mobile number and an SMS code.</p>
        <span class="btn btn-primary">Parent login</span>
      </a>
      <a class="p-card choice" href="admin/" target="_blank" rel="noopener">
        <span class="choice-ic staff" aria-hidden="true"><svg class="ic"><use href="#i-book"/></svg></span>
        <h2>School login</h2><p>For teachers, the office, the principal and management. Sign in with your school email and password.</p>
        <span class="btn btn-ghost">School login</span>
      </a>
      <a class="p-card choice choice-new" href="portal/signup.php">
        <span class="choice-ic new" aria-hidden="true"><svg class="ic"><use href="#i-check"/></svg></span>
        <h2>New here? Register</h2><p>Create an account with your mobile number and start your child's admission online. It takes about 10 minutes and you can save and finish later.</p>
        <span class="btn btn-sun">Register and apply</span>
      </a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
