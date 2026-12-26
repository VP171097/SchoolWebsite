<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_open('Applications', 'applications', 'applications.view');
$f = (string)($_GET['s'] ?? ''); $q = trim((string)($_GET['q'] ?? ''));
$counts = db()->query('SELECT status, COUNT(*) c FROM applications GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$sql = 'SELECT a.*, g.name gname, g.mobile FROM applications a JOIN guardians g ON g.id = a.guardian_id WHERE 1=1';
$args = [];
if ($f !== '' && isset(APP_STATUS[$f])) { $sql .= ' AND a.status = ?'; $args[] = $f; }
if ($q !== '') { $sql .= ' AND (a.app_no LIKE ? OR a.child_name LIKE ? OR g.mobile LIKE ? OR g.name LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%", "%$q%"); }
$rows = all($sql . ' ORDER BY a.id DESC LIMIT 300', $args);
admin_flash();
?>
<form class="row" method="get" style="margin-bottom:12px"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search application no., child, parent, mobile" size="40"><?php if ($f): ?><input type="hidden" name="s" value="<?= e($f) ?>"><?php endif; ?><button>Search</button></form>
<div class="chips"><a href="applications.php" class="<?= $f === '' ? 'on' : '' ?>">All (<?= array_sum($counts) ?>)</a>
  <?php foreach (APP_STATUS as $k => $l): ?><a href="?s=<?= $k ?>" class="<?= $f === $k ? 'on' : '' ?>"><?= $l ?> (<?= (int)($counts[$k] ?? 0) ?>)</a><?php endforeach; ?></div>
<div class="wrap"><table><thead><tr><th>Application</th><th>Child</th><th>Class</th><th>Parent</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="7">No applications match.</td></tr><?php endif; ?>
<?php foreach ($rows as $a): ?><tr>
  <td><?= e($a['app_no']) ?></td><td><?= e($a['child_name'] ?: 'Not filled yet') ?></td><td><?= e($a['class_applying'] ?: '') ?></td>
  <td><?= e($a['gname']) ?><br><a href="tel:<?= e($a['mobile']) ?>"><?= e($a['mobile']) ?></a></td>
  <td><?= status_badge($a['status']) ?></td><td><?= e(ist($a['submitted_at'], 'd M Y')) ?></td><td><a class="btn alt" href="application.php?id=<?= (int)$a['id'] ?>">Open</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_close();
