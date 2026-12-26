<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('enquiries.view');
$statuses = ['new', 'contacted', 'visited', 'admitted', 'closed'];
$filter = in_array($_GET['s'] ?? '', $statuses, true) ? (string)$_GET['s'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && can('enquiries.edit') && csrf_ok($_POST['csrf'] ?? null) && in_array($_POST['status'] ?? '', $statuses, true)) {
    db()->prepare('UPDATE enquiries SET status = ? WHERE id = ?')->execute([$_POST['status'], (int)$_POST['id']]);
    audit(staff_actor(), 'enquiry_status', 'enquiry', (int)$_POST['id'], (string)$_POST['status']);
    header('Location: enquiries.php' . ($filter ? '?s=' . $filter : '')); exit;
}
$rows = all('SELECT * FROM enquiries' . ($filter ? ' WHERE status = ?' : '') . ' ORDER BY id DESC LIMIT 500', $filter ? [$filter] : []);
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
    $f = fopen('php://output', 'w'); fputcsv($f, ['ID', 'Received (UTC)', 'Parent', 'Phone', 'Email', 'Child', 'Class', 'Visit date', 'Message', 'Status']);
    foreach ($rows as $r) fputcsv($f, [$r['id'], $r['created_at'], $r['parent_name'], $r['phone'], $r['email'], $r['child_name'], $r['class_applying'], $r['visit_date'], $r['message'], $r['status']]);
    exit;
}
$counts = db()->query('SELECT status, COUNT(*) c FROM enquiries GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
admin_open('Enquiries', 'enquiries', 'enquiries.view');
?>
<div class="chips"><a href="enquiries.php" class="<?= $filter === '' ? 'on' : '' ?>">All (<?= array_sum($counts) ?>)</a>
  <?php foreach ($statuses as $s): ?><a href="?s=<?= $s ?>" class="<?= $filter === $s ? 'on' : '' ?>"><?= ucfirst($s) ?> (<?= (int)($counts[$s] ?? 0) ?>)</a><?php endforeach; ?>
  <a href="?export=1<?= $filter ? '&s=' . $filter : '' ?>">Download CSV</a></div>
<div class="wrap"><table><thead><tr><th>Received</th><th>Parent</th><th>Child and class</th><th>Contact</th><th>Visit</th><th>Message</th><th>Status</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="7">No enquiries yet. New ones from the website appear here.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr><td><?= e(ist($r['created_at'], 'd M Y, g:i a')) ?></td><td><?= e($r['parent_name']) ?></td>
  <td><?= e($r['child_name'] ?: 'Not given') ?><br><small class="mute"><?= e($r['class_applying']) ?></small></td>
  <td><a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a><br><small class="mute"><?= e($r['email']) ?></small></td>
  <td><?= e($r['visit_date'] ?: '') ?></td><td><?= nl2br(e((string)$r['message'])) ?></td>
  <td><?php if (can('enquiries.edit')): ?><form method="post" class="row"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <select name="status" aria-label="Status"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select><button>Save</button></form>
    <?php else: ?><?= e(ucfirst($r['status'])) ?><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_close();
