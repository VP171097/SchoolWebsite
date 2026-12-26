<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_open('Students', 'students', 'students.view');
$year = (string)cfg('portal.academic_year');
$q = trim((string)($_GET['q'] ?? '')); $cl = (string)($_GET['class'] ?? '');
$sql = "SELECT s.*, ce.class_name, ce.section, ce.roll_no, g.name gname, g.mobile,
        COALESCE((SELECT SUM(amount_paise) FROM invoices i WHERE i.student_id = s.id AND i.status = 'unpaid'), 0) AS due,
        COALESCE((SELECT SUM(amount_paise) FROM invoices i WHERE i.student_id = s.id AND i.status = 'unpaid' AND i.due_date < date('now','localtime')), 0) AS overdue
        FROM students s JOIN guardians g ON g.id = s.guardian_id LEFT JOIN class_enrollments ce ON ce.student_id = s.id AND ce.academic_year = COALESCE((SELECT academic_year FROM class_enrollments WHERE student_id = s.id ORDER BY (academic_year = ?) DESC, academic_year DESC LIMIT 1), ?) WHERE 1=1";
$args = [$year, $year];
if ($q !== '') { $sql .= ' AND (s.enrollment_no LIKE ? OR s.name LIKE ? OR g.mobile LIKE ? OR g.name LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%", "%$q%"); }
if ($cl !== '') { $sql .= ' AND ce.class_name = ?'; $args[] = $cl; }
$rows = all($sql . ' ORDER BY s.enrollment_no LIMIT 500', $args);
$tot = one("SELECT COALESCE(SUM(amount_paise),0) due FROM invoices WHERE status='unpaid'")['due'];
$ovr = one("SELECT COALESCE(SUM(amount_paise),0) due FROM invoices WHERE status='unpaid' AND due_date < date('now','localtime')")['due'];
?>
<div class="grid" style="margin-bottom:14px"><div class="kpi"><b><?= count($rows) ?></b><span>students shown</span></div><div class="kpi"><b><?= inr((int)$tot) ?></b><span>total fees open</span></div><div class="kpi"><b><?= inr((int)$ovr) ?></b><span>of which overdue</span></div></div>
<form class="row" method="get" style="margin-bottom:12px"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Enrollment no., student, parent, mobile" size="40">
  <select name="class"><option value="">All classes</option><?php foreach (class_options() as $c): ?><option<?= $cl === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select><button>Search</button></form>
<div class="wrap"><table><thead><tr><th>Enrollment no.</th><th>Student</th><th>Class and roll</th><th>Parent</th><th>Fees open</th><th></th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="6">No students match.</td></tr><?php endif; ?>
<?php foreach ($rows as $s): ?><tr><td><strong><?= e($s['enrollment_no']) ?></strong></td><td><?= e($s['name']) ?></td>
  <td><?= e($s['class_name'] ?? '') ?>-<?= e($s['section'] ?? '') ?> · roll <?= (int)$s['roll_no'] ?></td>
  <td><?= e($s['gname']) ?><br><a href="tel:<?= e($s['mobile']) ?>"><?= e($s['mobile']) ?></a></td>
  <td><?= $s['due'] ? inr((int)$s['due']) . ($s['overdue'] ? ' <span class="badge b-red">overdue</span>' : '') : '<span class="badge b-green">Clear</span>' ?></td>
  <td><a class="btn alt" href="student.php?id=<?= (int)$s['id'] ?>">Open</a><?php if ($s['due'] && can('messages.send')): ?> <a class="btn" href="messages.php?remind=<?= urlencode($s['enrollment_no']) ?>">Send reminder</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_close();
