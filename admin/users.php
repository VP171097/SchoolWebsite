<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('users.manage');
$me = staff_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect('users.php', '', 'This page expired. Try again.');
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'add') {
            $name = trim((string)($_POST['name'] ?? '')); $email = strtolower(trim((string)($_POST['email'] ?? ''))); $role = (string)($_POST['role'] ?? ''); $pw = (string)($_POST['password'] ?? '');
            if (mb_strlen($name) < 2) throw new RuntimeException('Enter the full name.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
            if (!isset(STAFF_ROLES[$role])) throw new RuntimeException('Choose a role.');
            if (strlen($pw) < 8) throw new RuntimeException('Use a password of at least 8 characters.');
            if (one('SELECT 1 FROM staff_users WHERE email = ?', [$email])) throw new RuntimeException('That email already has an account.');
            $id = staff_create($name, $email, $role, $pw);
            audit(staff_actor(), 'staff_created', 'staff', $id, $role);
            admin_redirect('users.php', "Account created for $name. Share the password with them in person.");
        }
        $uid = (int)($_POST['id'] ?? 0); $target = one('SELECT * FROM staff_users WHERE id = ?', [$uid]);
        if (!$target) throw new RuntimeException('Account not found.');
        if ($act === 'toggle') {
            if ($uid === (int)$me['id']) throw new RuntimeException('You cannot deactivate your own account.');
            $new = $target['active'] ? 0 : 1;
            if (!$new && $target['role'] === 'admin' && (int)one("SELECT COUNT(*) c FROM staff_users WHERE role='admin' AND active=1")['c'] <= 1) throw new RuntimeException('Keep at least one active administrator.');
            db()->prepare('UPDATE staff_users SET active = ? WHERE id = ?')->execute([$new, $uid]);
            audit(staff_actor(), $new ? 'staff_activated' : 'staff_deactivated', 'staff', $uid);
            admin_redirect('users.php', $new ? 'Account reactivated.' : 'Account deactivated. They can no longer sign in.');
        }
        if ($act === 'role') {
            $role = (string)($_POST['role'] ?? ''); if (!isset(STAFF_ROLES[$role])) throw new RuntimeException('Choose a role.');
            if ($target['role'] === 'admin' && $role !== 'admin' && (int)one("SELECT COUNT(*) c FROM staff_users WHERE role='admin' AND active=1")['c'] <= 1) throw new RuntimeException('Keep at least one active administrator.');
            db()->prepare('UPDATE staff_users SET role = ? WHERE id = ?')->execute([$role, $uid]);
            audit(staff_actor(), 'staff_role_changed', 'staff', $uid, $role);
            admin_redirect('users.php', 'Role updated.');
        }
        if ($act === 'password') {
            $pw = (string)($_POST['password'] ?? ''); if (strlen($pw) < 8) throw new RuntimeException('Use a password of at least 8 characters.');
            db()->prepare('UPDATE staff_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $uid]);
            audit(staff_actor(), 'staff_password_reset', 'staff', $uid);
            admin_redirect('users.php', 'Password changed.');
        }
    } catch (RuntimeException $e) { admin_redirect('users.php', '', $e->getMessage()); }
}
$users = all('SELECT * FROM staff_users ORDER BY active DESC, role, name');
$tok = csrf_token();
admin_open('Staff accounts', 'staff', 'users.manage');
admin_flash();
?>
<div class="card"><h2 style="margin-top:0">What each role can do</h2>
  <div class="wrap"><table><thead><tr><th>Role</th><th>Access</th></tr></thead><tbody>
  <?php foreach (STAFF_ROLES as $k => [$label, $desc]): ?><tr><td><strong><?= e($label) ?></strong></td><td><?= e($desc) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr>
  <td><?= e($u['name']) ?><?= (int)$u['id'] === (int)$me['id'] ? ' <small class="mute">(you)</small>' : '' ?></td><td><?= e($u['email']) ?></td>
  <td><form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="role">
    <select name="role" aria-label="Role for <?= e($u['name']) ?>"><?php foreach (STAFF_ROLES as $k => [$label]): ?><option value="<?= $k ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="alt">Change</button></form></td>
  <td><?= $u['last_login_at'] ? e(ist($u['last_login_at'], 'd M Y, g:i a')) : '<span class="mute">Never</span>' ?></td>
  <td><span class="badge <?= $u['active'] ? 'b-green' : 'b-grey' ?>"><?= $u['active'] ? 'Active' : 'Deactivated' ?></span></td>
  <td><div class="row">
    <form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="password"><input type="text" name="password" placeholder="New password" minlength="8" size="14" autocomplete="off"><button class="alt">Reset</button></form>
    <form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="alt"><?= $u['active'] ? 'Deactivate' : 'Reactivate' ?></button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div>
<h2>Add a staff account</h2>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="add">
  <div class="row"><input name="name" placeholder="Full name" required><input name="email" type="email" placeholder="Email (used to sign in)" required size="28">
    <select name="role" required><option value="">Role</option><?php foreach (STAFF_ROLES as $k => [$label]): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?></select>
    <input name="password" type="text" placeholder="Temporary password (8+ characters)" minlength="8" required size="30" autocomplete="off"><button>Create account</button></div></form>
<?php admin_close();
