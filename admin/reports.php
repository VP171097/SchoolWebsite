<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_open('Reports', 'reports', 'reports.view');

$year = (string)cfg('portal.academic_year');
$today = date('Y-m-d');
$n = fn(string $sql, array $a = []) => (int)(one($sql, $a)['v'] ?? 0);
$bar = function (int $v, int $max, string $cls = '') { $w = $max > 0 ? max(2, (int)round($v / $max * 100)) : 0; return '<span class="bar ' . $cls . '"><i style="width:' . ($v > 0 ? $w : 0) . '%"></i></span>'; };

// Admissions funnel
$enq = $n('SELECT COUNT(*) v FROM enquiries');
$enq30 = $n("SELECT COUNT(*) v FROM enquiries WHERE created_at >= datetime('now','-30 days')");
$apps = $n('SELECT COUNT(*) v FROM applications WHERE academic_year = ?', [$year]);
$submitted = $n("SELECT COUNT(*) v FROM applications WHERE academic_year = ? AND status != 'draft'", [$year]);
$offered = $n("SELECT COUNT(*) v FROM applications WHERE academic_year = ? AND status IN ('offered','accepted')", [$year]);
$enrolled = $n("SELECT COUNT(*) v FROM class_enrollments WHERE academic_year = ?", [$year]);
$funnel = [['Enquiries', $enq], ['Applications started', $apps], ['Applications submitted', $submitted], ['Seats offered', $offered], ['Enrolled', $enrolled]];
$byStatus = all('SELECT status, COUNT(*) c FROM applications WHERE academic_year = ? GROUP BY status', [$year]);
$byStatus = array_column($byStatus, 'c', 'status');

// Money
$billed = $n("SELECT COALESCE(SUM(amount_paise),0) v FROM invoices WHERE academic_year = ? AND status != 'void'", [$year]);
$collected = $n("SELECT COALESCE(SUM(amount_paise),0) v FROM invoices WHERE academic_year = ? AND status = 'paid'", [$year]);
$open = $n("SELECT COALESCE(SUM(amount_paise),0) v FROM invoices WHERE academic_year = ? AND status = 'unpaid'", [$year]);
$overdue = $n("SELECT COALESCE(SUM(amount_paise),0) v FROM invoices WHERE academic_year = ? AND status = 'unpaid' AND due_date < ?", [$year, $today]);
$dueSoFar = $collected + $overdue; // everything that has fallen due so far: paid plus overdue
$rate = $dueSoFar > 0 ? round($collected / $dueSoFar * 100) : 100;
$overdueCount = $n("SELECT COUNT(DISTINCT student_id) v FROM invoices WHERE academic_year = ? AND status = 'unpaid' AND due_date < ? AND student_id IS NOT NULL", [$year, $today]);

$byHead = all("SELECT head, SUM(amount_paise) billed, SUM(CASE WHEN status='paid' THEN amount_paise ELSE 0 END) paid,
               SUM(CASE WHEN status='unpaid' THEN amount_paise ELSE 0 END) open FROM invoices WHERE academic_year = ? AND status != 'void' GROUP BY head ORDER BY MIN(due_date), head", [$year]);
$months = all("SELECT strftime('%Y-%m', paid_at, '+5 hours', '+30 minutes') m, SUM(amount_paise) t, COUNT(*) c FROM payments WHERE status='paid' AND paid_at >= datetime('now','-7 months') GROUP BY m ORDER BY m");
$methods = all("SELECT CASE WHEN gateway = 'offline' THEN 'Office (' || COALESCE(method,'cash') || ')' ELSE 'Online' END k, COUNT(*) c, SUM(amount_paise) t FROM payments WHERE status='paid' GROUP BY k ORDER BY t DESC");

// Classes
$classes = class_options(); $secs = count((array)cfg('portal.sections')); $cap = (int)cfg('portal.section_capacity');
$cls = array_column(all('SELECT class_name, COUNT(*) c FROM class_enrollments WHERE academic_year = ? GROUP BY class_name', [$year]), 'c', 'class_name');
$money = [];
foreach (all("SELECT ce.class_name k, SUM(CASE WHEN i.status='paid' THEN i.amount_paise ELSE 0 END) paid,
              SUM(CASE WHEN i.status='unpaid' AND i.due_date < ? THEN i.amount_paise ELSE 0 END) overdue
              FROM invoices i JOIN class_enrollments ce ON ce.student_id = i.student_id AND ce.academic_year = i.academic_year WHERE i.academic_year = ? GROUP BY ce.class_name", [$today, $year]) as $r) $money[$r['k']] = $r;
$totalSeats = count($classes) * $secs * $cap;

$maxMonth = max([1, ...array_map(fn($m) => (int)$m['t'], $months)]);
$maxFunnel = max(1, $enq, $apps);
?>
<style>
.bar{display:inline-block;width:100%;height:10px;background:var(--mist);border-radius:99px;overflow:hidden;vertical-align:middle}.bar i{display:block;height:100%;background:var(--cobalt);border-radius:99px}
.bar.g i{background:#19b28a}.bar.r i{background:#e0455b}.bar.y i{background:#e0a500}
.cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:16px;margin-bottom:16px}.cols .card{margin:0}.num{text-align:right;white-space:nowrap}
.kpi small{display:block;margin-top:2px;color:var(--muted)}
@media print{header.top,.noprint{display:none}main{padding:0}.card,.kpi{break-inside:avoid}}
</style>
<p class="mute noprint">Academic year <?= e($year) ?>. Totals only, no names. <a href="#" onclick="print();return false">Print or save as PDF</a></p>
<div class="grid" style="margin-bottom:16px">
  <div class="kpi"><b><?= inr($collected) ?></b><span>fees collected</span><small><?= $billed ? round($collected / $billed * 100) : 0 ?>% of <?= inr($billed) ?> billed</small></div>
  <div class="kpi"><b><?= inr($overdue) ?></b><span>overdue</span><small><?= $overdueCount ?> students with an overdue fee</small></div>
  <div class="kpi"><b><?= $rate ?>%</b><span>collection rate</span><small>of fees that have fallen due so far</small></div>
  <div class="kpi"><b><?= $enrolled ?></b><span>students enrolled</span><small><?= $totalSeats ? round($enrolled / $totalSeats * 100) : 0 ?>% of <?= $totalSeats ?> seats</small></div>
  <div class="kpi"><b><?= $submitted ?></b><span>applications submitted</span><small><?= $enq30 ?> enquiries in the last 30 days</small></div>
</div>

<div class="cols">
  <div class="card"><h2 style="margin-top:0">Admissions funnel</h2>
    <table><tbody><?php foreach ($funnel as $i => [$l, $v]): ?><tr><td><?= e($l) ?></td><td style="width:42%"><?= $bar($v, $maxFunnel, $i === 4 ? 'g' : '') ?></td><td class="num"><strong><?= $v ?></strong><?= $i >= 2 && $apps ? ' <small class="mute">' . round($v / $apps * 100) . '%</small>' : '' ?></td></tr><?php endforeach; ?></tbody></table>
    <p class="mute" style="margin-bottom:0">Percentages are of applications started. Applications by status: <?php foreach (APP_STATUS as $k => $l) echo e($l) . ' ' . (int)($byStatus[$k] ?? 0) . ' · '; ?></p></div>

  <div class="card"><h2 style="margin-top:0">Collected by month</h2>
    <?php if (!$months): ?><p class="mute">No payments yet.</p><?php endif; ?>
    <table><tbody><?php foreach ($months as $m): ?><tr><td><?= e(date('M Y', strtotime($m['m'] . '-01'))) ?></td><td style="width:45%"><?= $bar((int)$m['t'], $maxMonth, 'g') ?></td><td class="num"><strong><?= inr((int)$m['t']) ?></strong> <small class="mute"><?= (int)$m['c'] ?> payments</small></td></tr><?php endforeach; ?></tbody></table></div>

  <div class="card"><h2 style="margin-top:0">Fees by type</h2>
    <div class="wrap"><table><thead><tr><th>Fee</th><th class="num">Billed</th><th class="num">Collected</th><th class="num">Open</th></tr></thead><tbody>
    <?php foreach ($byHead as $h): ?><tr><td><?= e($h['head']) ?></td><td class="num"><?= inr((int)$h['billed']) ?></td><td class="num"><?= inr((int)$h['paid']) ?></td><td class="num"><?= inr((int)$h['open']) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php if ($methods): ?><p class="mute" style="margin-bottom:0">How parents paid: <?php foreach ($methods as $m) echo e($m['k']) . ' ' . (int)$m['c'] . ' (' . inr((int)$m['t']) . ') · '; ?></p><?php endif; ?></div>
</div>

<?php
$since = date('Y-m-d', strtotime('-30 days'));
$attAll = one("SELECT COUNT(*) t, SUM(status != 'absent') came FROM attendance WHERE on_date >= ?", [$since]);
$attCls = all("SELECT ce.class_name k, COUNT(*) t, SUM(a.status != 'absent') came FROM attendance a JOIN class_enrollments ce ON ce.student_id = a.student_id AND ce.academic_year = ? WHERE a.on_date >= ? GROUP BY ce.class_name", [$year, $since]);
usort($attCls, fn($x, $y) => att_class_order($x['k']) <=> att_class_order($y['k']));
$attPct = (int)$attAll['t'] ? (int)round($attAll['came'] / $attAll['t'] * 100) : null;
$todayMarked = (int)one('SELECT COUNT(*) v FROM attendance_registers WHERE on_date = ?', [$today])['v']; $classCount = (int)one('SELECT COUNT(*) v FROM (SELECT 1 FROM class_enrollments WHERE academic_year = ? GROUP BY class_name, section)', [$year])['v'];
?>
<div class="card"><h2 style="margin-top:0">Attendance, last 30 days</h2>
  <?php if ($attPct === null): ?><p class="mute">No attendance has been marked yet.</p><?php else: ?>
  <p><strong style="font-size:1.6rem"><?= $attPct ?>%</strong> of school days attended across the school. Today: <?= $todayMarked ?> of <?= $classCount ?> classes have been marked.</p>
  <div class="wrap"><table><tbody><?php foreach ($attCls as $a): $pc = (int)round($a['came'] / $a['t'] * 100); ?><tr><td><?= e($a['k']) ?></td><td style="width:50%"><?= $bar($pc, 100, $pc < 85 ? 'r' : ($pc < 92 ? 'y' : 'g')) ?></td><td class="num"><strong><?= $pc ?>%</strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<div class="card"><h2 style="margin-top:0">Classes: seats and fees</h2>
  <div class="wrap"><table><thead><tr><th>Class</th><th class="num">Enrolled</th><th style="width:22%">Seats used (<?= $secs * $cap ?> per class)</th><th class="num">Collected</th><th class="num">Overdue</th></tr></thead><tbody>
  <?php foreach ($classes as $c): $e = (int)($cls[$c] ?? 0); $m = $money[$c] ?? ['paid' => 0, 'overdue' => 0]; $pct = $secs * $cap ? $e / ($secs * $cap) : 0; ?>
    <tr><td><?= e($c) ?></td><td class="num"><?= $e ?></td><td><?= $bar($e, $secs * $cap, $pct > .9 ? 'r' : ($pct > .7 ? 'y' : '')) ?></td><td class="num"><?= inr((int)$m['paid']) ?></td><td class="num"><?= (int)$m['overdue'] ? '<span class="badge b-red">' . inr((int)$m['overdue']) . '</span>' : '<span class="mute">None</span>' ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php admin_close();
