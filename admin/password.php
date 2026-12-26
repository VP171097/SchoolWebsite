<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('');
$me = staff_user(); $self = 'password.php';
$row = one('SELECT * FROM staff_users WHERE id = ?', [(int)$me['id']]);
$shared = (bool)$row['shared'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($self, '', 'This page expired. Try again.');
    if ($shared) admin_redirect($self, '', 'This is a shared account. Ask the office administrator to change its password.');
    $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? ''); $again = (string)($_POST['again'] ?? '');
    usleep(300000);
    if (!password_verify($cur, $row['password_hash'])) admin_redirect($self, '', 'The current password is not correct.');
    if (strlen($new) < 8) admin_redirect($self, '', 'Use a new password of at least 8 characters.');
    if ($new !== $again) admin_redirect($self, '', 'The two new passwords do not match.');
    if (password_verify($new, $row['password_hash'])) admin_redirect($self, '', 'Choose a password you have not used just now.');
    db()->prepare('UPDATE staff_users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $row['id']]);
    audit(staff_actor(), 'staff_password_changed', 'staff', $row['id'], 'by the user');
    admin_redirect($self, 'Your password has been changed. Use it the next time you sign in.');
}
$home = STAFF_HOME[$me['role']] ?? 'reports.php';
admin_open('Change password', 'password', '');
admin_flash(); $tok = csrf_token();
?>
<div class="card" style="max-width:460px">
<?php if ($shared): ?>
  <h2 style="margin-top:0">This is a shared account</h2>
  <p>More than one person uses <b><?= e($me['email']) ?></b>, so its password cannot be changed here. Ask the office administrator to set a new one.</p>
<?php else: ?>
  <h2 style="margin-top:0">Change your password</h2>
  <form method="post" class="payform" style="display:grid;gap:10px"><input type="hidden" name="csrf" value="<?= e($tok) ?>">
    <label style="display:grid;gap:4px">Current password<input type="password" name="current" autocomplete="current-password" required></label>
    <label style="display:grid;gap:4px">New password (8 or more characters)<input type="password" name="new" minlength="8" autocomplete="new-password" required></label>
    <label style="display:grid;gap:4px">New password again<input type="password" name="again" minlength="8" autocomplete="new-password" required></label>
    <button>Change password</button></form>
<?php endif; ?>
<p class="mute" style="margin-bottom:0"><a href="<?= e($home) ?>">Back</a></p></div>
<?php admin_close();
