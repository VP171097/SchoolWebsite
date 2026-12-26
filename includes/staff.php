<?php
declare(strict_types=1);
/** School staff accounts, roles and permissions. Loaded by portal.php. */

const STAFF_ROLES = [
    'admin'      => ['Office administrator', 'Runs the admissions desk and payments, and manages staff accounts.'],
    'admissions' => ['Admissions officer', 'Handles enquiries and applications: reviews, verifies documents, offers seats, records admission-fee payments after checking them.'],
    'accountant' => ['Accountant', 'Sees students, fees and payments, records payments after checking name and transaction number, views reports.'],
    'principal'  => ['Principal', 'Views everything (enquiries, applications, students, payments, reports). Cannot change records.'],
    'teacher'    => ['Teacher', 'Marks attendance only for the class assigned to them for the dates assigned, and can cover another class when its teacher is absent.'],
    'management' => ['Management', 'Sees the aggregated reports only. No names or personal details.'],
];

const STAFF_PERMS = [
    'reports.view'        => ['admin', 'principal', 'management', 'accountant'],
    'enquiries.view'      => ['admin', 'admissions', 'principal'],
    'enquiries.edit'      => ['admin', 'admissions'],
    'applications.view'   => ['admin', 'admissions', 'principal'],
    'applications.decide' => ['admin', 'admissions'],
    'students.view'       => ['admin', 'admissions', 'principal', 'accountant'],
    'payments.view'       => ['admin', 'principal', 'accountant'],
    'payments.record'     => ['admin', 'accountant', 'admissions'],
    'users.manage'        => ['admin'],
    'attendance.mark'     => ['teacher'],
    'attendance.view'     => ['admin', 'principal'],
    'roster.manage'       => ['admin'],
    'timetable.view'      => ['admin', 'principal', 'teacher'],
    'timetable.manage'    => ['admin'],
    'timetable.tab'       => ['principal', 'teacher'],
    'holidays.view'       => ['admin', 'principal', 'management', 'accountant', 'admissions', 'teacher'],
    'holidays.manage'     => ['admin'],
    'holidays.tab'        => ['principal', 'management', 'accountant', 'admissions', 'teacher'],
    'messages.send'       => ['admin', 'accountant', 'admissions', 'teacher'],
];

const STAFF_HOME = ['admin' => 'reports.php', 'principal' => 'reports.php', 'management' => 'reports.php', 'accountant' => 'payments.php', 'admissions' => 'applications.php', 'teacher' => 'attendance.php'];

function staff_user(): ?array {
    static $cache = [];
    start_session();
    $id = (int)($_SESSION['staff_id'] ?? 0);
    if (!$id) return null;
    if (!array_key_exists($id, $cache)) $cache[$id] = one('SELECT id, name, email, role, shared FROM staff_users WHERE id = ? AND active = 1', [$id]);
    if (!$cache[$id]) { unset($_SESSION['staff_id']); return null; }
    return $cache[$id];
}

function is_staff(): bool { return staff_user() !== null; }

function can(string $perm): bool {
    $u = staff_user();
    return $u !== null && in_array($u['role'], STAFF_PERMS[$perm] ?? [], true);
}

function staff_actor(): string { $u = staff_user(); return $u ? 'staff:' . $u['id'] : 'staff:unknown'; }

function staff_create(string $name, string $email, string $role, string $password, ?bool $shared = null): int {
    $shared ??= $role !== 'teacher';
    if (!isset(STAFF_ROLES[$role])) throw new InvalidArgumentException('Unknown role.');
    db()->prepare('INSERT INTO staff_users(name, email, role, password_hash, shared, created_at) VALUES (?,?,?,?,?,?)')
        ->execute([$name, strtolower($email), $role, password_hash($password, PASSWORD_DEFAULT), $shared ? 1 : 0, now_utc()]);
    return (int)db()->lastInsertId();
}

/** Returns null on success, or an error message. Slows down guessing and locks after repeated failures from one address. */
function staff_login(string $email, string $password): ?string {
    start_session();
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $since = gmdate('Y-m-d H:i:s', time() - 900);
    $fails = one("SELECT COUNT(*) c FROM audit_log WHERE action = 'staff_login_failed' AND detail = ? AND at > ?", [$ip, $since]);
    if ((int)$fails['c'] >= 8) return 'Too many failed attempts. Please wait 15 minutes and try again.';
    usleep(300000);
    $email = strtolower(trim($email));

    // First run on an existing install: the old single admin password creates the first administrator.
    $legacy = (string)cfg('admin_password_hash', '');
    if ($legacy !== '' && (int)one('SELECT COUNT(*) c FROM staff_users')['c'] === 0 && password_verify($password, $legacy)) {
        staff_create('Office administrator', $email ?: 'admin@school.local', 'admin', $password);
    }
    $u = one('SELECT * FROM staff_users WHERE email = ? AND active = 1', [$email]);
    $ok = password_verify($password, $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltuseThisHashOnlyToSpendTime0123456');
    if (!$u || !$ok) { audit('system', 'staff_login_failed', 'staff', 0, $ip); return 'Email or password is not correct.'; }
    session_regenerate_id(true);
    $_SESSION['staff_id'] = (int)$u['id'];
    db()->prepare('UPDATE staff_users SET last_login_at = ? WHERE id = ?')->execute([now_utc(), $u['id']]);
    audit('staff:' . $u['id'], 'staff_login', 'staff', $u['id']);
    return null;
}

function staff_logout(): void { start_session(); $_SESSION = []; session_destroy(); }

/** "staff:3" becomes the person's name and role. */
function staff_label(string $actor): string {
    if (!preg_match('/^staff:(\d+)$/', $actor, $m)) return $actor;
    $u = one('SELECT name, role FROM staff_users WHERE id = ?', [(int)$m[1]]);
    return $u ? $u['name'] . ' (' . (STAFF_ROLES[$u['role']][0] ?? $u['role']) . ')' : 'School office';
}
