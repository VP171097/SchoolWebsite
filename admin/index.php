<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
start_session();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$hash = (string)cfg('admin_password_hash', '');
$err = '';

if (isset($_GET['logout'])) { $_SESSION = []; session_destroy(); header('Location: ./'); exit; }

if ($hash !== '' && ($_POST['action'] ?? '') === 'login' && csrf_ok($_POST['csrf'] ?? null)) {
    usleep(400000);
    if (password_verify((string)($_POST['password'] ?? ''), $hash)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: ./'); exit;
    }
    $err = 'That password is not correct.';
}
$in = $hash !== '' && !empty($_SESSION['admin']);

if ($in && ($_POST['action'] ?? '') === 'status' && csrf_ok($_POST['csrf'] ?? null)) {
    $ok = ['new','contacted','visited','admitted','closed'];
    if (in_array($_POST['status'] ?? '', $ok, true)) {
        db()->prepare('UPDATE enquiries SET status=? WHERE id=?')->execute([$_POST['status'], (int)$_POST['id']]);
    }
    header('Location: ./?' . http_build_query(array_filter(['s' => $_GET['s'] ?? '']))); exit;
}

$filter = $_GET['s'] ?? '';
$rows = [];
if ($in) {
    $sql = 'SELECT * FROM enquiries' . ($filter ? ' WHERE status = :s' : '') . ' ORDER BY id DESC LIMIT 500';
    $q = db()->prepare($sql);
    $filter ? $q->execute([':s' => $filter]) : $q->execute();
    $rows = $q->fetchAll();

    if (isset($_GET['export'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
        $f = fopen('php://output', 'w');
        fputcsv($f, ['ID','Received','Parent','Phone','Email','Child','Class','Visit date','Message','Status']);
        foreach ($rows as $r) fputcsv($f, [$r['id'],$r['created_at'],$r['parent_name'],$r['phone'],$r['email'],$r['child_name'],$r['class_applying'],$r['visit_date'],$r['message'],$r['status']]);
        exit;
    }
    $counts = db()->query('SELECT status, COUNT(*) c FROM enquiries GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
}
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>Admissions desk · <?= e(cfg('school.name')) ?></title>
<style>
:root{--ink:#101b3d;--cobalt:#2f4bff;--mist:#eef3ff;--line:#d9e1f5;--paper:#fafbff}
*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,sans-serif;color:var(--ink);background:var(--paper)}
header{background:var(--ink);color:#fff;padding:14px 20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
header a{color:#cdd8ff;margin-left:14px}main{max-width:1200px;margin:0 auto;padding:20px}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 16px}.chips a{padding:6px 12px;border-radius:99px;background:var(--mist);color:var(--ink);text-decoration:none;border:1px solid var(--line)}
.chips a.on{background:var(--cobalt);color:#fff;border-color:var(--cobalt)}
table{width:100%;border-collapse:collapse;background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden}
th,td{padding:10px 12px;text-align:left;vertical-align:top;border-bottom:1px solid var(--line)}th{background:var(--mist);font-size:13px}
.wrap{overflow-x:auto}select,button,input{font:inherit;padding:8px 10px;border-radius:8px;border:1px solid var(--line)}
button{background:var(--cobalt);color:#fff;border-color:var(--cobalt);cursor:pointer}
.login{max-width:340px;margin:12vh auto;background:#fff;padding:24px;border:1px solid var(--line);border-radius:14px}
.err{color:#b3261e}small{color:#5b6890}
</style></head><body>
<?php if (!$in): ?>
  <form class="login" method="post">
    <h1 style="margin-top:0">Admissions desk</h1>
    <?php if ($hash === ''): ?>
      <p>The admin login is switched off. Generate a password hash and add it to <code>includes/config.local.php</code>. See the README.</p>
    <?php else: ?>
      <input type="hidden" name="action" value="login"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <p><label>Password<br><input type="password" name="password" autocomplete="current-password" required style="width:100%"></label></p>
      <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif; ?>
      <button>Sign in</button>
    <?php endif; ?>
  </form>
<?php else: ?>
  <header><strong><?= e(cfg('school.name')) ?> · Admissions desk</strong>
    <nav><a href="applications.php">Applications</a><a href="students.php">Students</a><a href="payments.php">Payments</a><a href="?export=1<?= $filter ? '&s=' . e($filter) : '' ?>">Download CSV</a><a href="?logout=1">Sign out</a></nav></header>
  <main>
    <div class="chips">
      <a href="./" class="<?= $filter === '' ? 'on' : '' ?>">All</a>
      <?php foreach (['new','contacted','visited','admitted','closed'] as $s): ?>
        <a href="?s=<?= $s ?>" class="<?= $filter === $s ? 'on' : '' ?>"><?= ucfirst($s) ?> (<?= (int)($counts[$s] ?? 0) ?>)</a>
      <?php endforeach; ?>
    </div>
    <div class="wrap"><table>
      <thead><tr><th>Received</th><th>Parent</th><th>Child and class</th><th>Contact</th><th>Visit</th><th>Message</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="7">No enquiries yet. New ones from the website appear here.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['created_at']) ?> <small>UTC</small></td>
          <td><?= e($r['parent_name']) ?></td>
          <td><?= e($r['child_name'] ?: 'Not given') ?><br><small><?= e($r['class_applying']) ?></small></td>
          <td><a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a><br><small><?= e($r['email']) ?></small></td>
          <td><?= e($r['visit_date'] ?: '') ?></td>
          <td><?= nl2br(e($r['message'])) ?></td>
          <td><form method="post" style="display:flex;gap:6px">
            <input type="hidden" name="action" value="status"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <select name="status" aria-label="Status">
              <?php foreach (['new','contacted','visited','admitted','closed'] as $s): ?>
                <option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select><button>Save</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </main>
<?php endif; ?>
</body></html>
