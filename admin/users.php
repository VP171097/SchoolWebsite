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
            $name = trim((string)($_POST['name'] ?? '')); $email = strtolower(trim((string)($_POST['email'] ?? ''))); $pw = (string)($_POST['password'] ?? '');
            if (mb_strlen($name) < 2) throw new RuntimeException('Enter the full name.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
            if (strlen($pw) < 8) throw new RuntimeException('Use a temporary password of at least 8 characters.');
            if (one('SELECT 1 FROM staff_users WHERE email = ?', [$email])) throw new RuntimeException('That email already has an account.');
            $id = staff_create($name, $email, 'teacher', $pw, false);
            audit(staff_actor(), 'staff_created', 'staff', $id, 'teacher');
            admin_redirect('users.php', "Teacher login created for $name. Give them the temporary password in person; they can change it after signing in.");
        }
        if ($act === 'delete') {
            $uid = (int)($_POST['id'] ?? 0); $target = one('SELECT * FROM staff_users WHERE id = ?', [$uid]);
            if (!$target) throw new RuntimeException('Account not found.');
            if ($target['role'] !== 'teacher') throw new RuntimeException('Only teacher logins can be deleted. The office accounts are shared and stay.');
            if ($target['removed_at']) throw new RuntimeException('That login is already deleted.');
            tx(function () use ($uid) {
                $p = db(); $today = date('Y-m-d');
                $p->prepare('DELETE FROM timetable_slots WHERE staff_id = ?')->execute([$uid]);
                $p->prepare("UPDATE teacher_assignments SET status = 'cancelled' WHERE staff_id = ? AND status = 'active' AND starts_on >= ?")->execute([$uid, $today]);
                $p->prepare("UPDATE teacher_assignments SET ends_on = ? WHERE staff_id = ? AND status = 'active' AND starts_on < ? AND ends_on >= ?")->execute([date('Y-m-d', strtotime('-1 day')), $uid, $today, $today]);
                $p->prepare('DELETE FROM teacher_absences WHERE staff_id = ? AND on_date >= ?')->execute([$uid, $today]);
                // Blocks sign-in for good and frees the email, but keeps the name on past attendance records.
                $p->prepare('UPDATE staff_users SET active = 0, email = ?, password_hash = ?, removed_at = ? WHERE id = ?')->execute(['removed-' . $uid . '@removed.invalid', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), now_utc(), $uid]);
            });
            audit(staff_actor(), 'staff_deleted', 'staff', $uid, 'teacher ' . $target['name']);
            admin_redirect('users.php', $target['name'] . "'s login was deleted. Their timetable periods and future classes were cleared.");
        }
    } catch (RuntimeException $e) { admin_redirect('users.php', '', $e->getMessage()); }
}
$showRemoved = !empty($_GET['removed']);
$users = all('SELECT * FROM staff_users' . ($showRemoved ? '' : ' WHERE removed_at IS NULL') . ' ORDER BY (removed_at IS NOT NULL), active DESC, role, name');
$tok = csrf_token();
admin_open('Staff accounts', 'staff', 'users.manage');
admin_flash();
?>
<div class="card"><h2 style="margin-top:0">What each role can do</h2>
  <div class="wrap"><table><thead><tr><th>Role</th><th>Access</th></tr></thead><tbody>
  <?php foreach (STAFF_ROLES as $k => [$label, $desc]): ?><tr><td><strong><?= e($label) ?></strong></td><td><?= e($desc) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<p class="row"><a class="btn alt" href="users.php<?= $showRemoved ? '' : '?removed=1' ?>"><?= $showRemoved ? 'Hide deleted logins' : 'Show deleted logins' ?></a> <span class="mute">When a teacher leaves, use <b>Delete login</b>.</span></p>
<div class="wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr>
  <td><?= e($u['name']) ?><?= (int)$u['id'] === (int)$me['id'] ? ' <small class="mute">(you)</small>' : '' ?></td><td><?= e($u['email']) ?></td>
  <td><?= e(STAFF_ROLES[$u['role']][0] ?? $u['role']) ?></td>
  <td><?= $u['last_login_at'] ? e(ist($u['last_login_at'], 'd M Y, g:i a')) : '<span class="mute">Never</span>' ?></td>
  <td><span class="badge <?= $u['removed_at'] ? 'b-grey' : 'b-green' ?>"><?= $u['removed_at'] ? 'Deleted' : 'Active' ?></span><?= $u['role'] !== 'teacher' ? ' <span class="badge b-sun" title="One account shared by the office. It cannot be created again, deleted or have its password changed here.">Shared</span>' : '' ?></td>
  <td><?php if ($u['removed_at']): ?><span class="mute">Deleted <?= e(ist($u['removed_at'], 'd M Y')) ?></span>
    <?php elseif ($u['role'] === 'teacher'): ?><form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="delete"><button class="danger" onclick="return confirm('Delete the login for <?= e(addslashes($u['name'])) ?>? They will never be able to sign in again, and their timetable periods and future classes will be cleared. Their name stays on past attendance records.')">Delete login</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<h2>Add a teacher login</h2>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="add">
  <div class="row"><input name="name" placeholder="Teacher's full name" required><input name="email" type="email" placeholder="Email (used to sign in)" required size="28">
    <input name="password" type="text" placeholder="Temporary password (8+ characters)" minlength="8" required size="30" autocomplete="off"><button>Create teacher login</button></div>
  <p class="mute" style="margin-bottom:0">The administrator can only create or delete teacher logins. The office accounts (administrator, accountant, admissions, principal, management) are one shared account each. The administrator cannot see or reset anyone's password: each teacher changes their own after signing in.</p></form>
<?php admin_close();
