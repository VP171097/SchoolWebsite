<?php
declare(strict_types=1);
require __DIR__ . '/../includes/portal.php';
require_once __DIR__ . '/../includes/portal-layout.php';
$g = current_guardian();
if (!$g) { header('Location: login.php?next=calendar.php'); exit; }
$m = (string)($_GET['m'] ?? date('Y-m')); if (!preg_match('/^\d{4}-\d{2}$/', $m)) $m = date('Y-m');
[$y, $mo] = array_map('intval', explode('-', $m));
$prev = date('Y-m', strtotime("$m-01 -1 month")); $next = date('Y-m', strtotime("$m-01 +1 month"));
$list = all('SELECT * FROM holidays WHERE ends_on >= ? ORDER BY starts_on LIMIT 12', [date('Y-m-d')]);
$page = portal_open('School calendar', $g);
?>
<style><?= CALENDAR_CSS ?></style>
<section class="section p-section"><div class="wrap p-wrap">
  <h1 class="p-title">School calendar</h1>
  <p class="mute">Holidays and closures are marked in yellow. Sundays are always closed. The school is open Monday to Saturday, 7:30 am to 2:00 pm.</p>
  <div class="row" style="display:flex;gap:10px;align-items:center;margin:10px 0"><a class="btn btn-ghost btn-sm" href="?m=<?= $prev ?>">&larr; Previous</a><strong><?= e(date('F Y', strtotime("$m-01"))) ?></strong><a class="btn btn-ghost btn-sm" href="?m=<?= $next ?>">Next &rarr;</a><a class="btn btn-ghost btn-sm" href="calendar.php">Today</a></div>
  <?php render_month_calendar($y, $mo); ?>
  <h2 style="margin-top:24px">Coming up</h2>
  <?php if (!$list): ?><p class="mute">No holidays have been added yet.</p><?php endif; ?>
  <ul class="plain"><?php foreach ($list as $h): ?><li><strong><?= e($h['name']) ?></strong>: <?= e(holiday_range_text($h)) ?><?= $h['kind'] === 'closure' ? ' <span class="badge b-red">Unplanned closure</span>' : '' ?></li><?php endforeach; ?></ul>
  <p><a class="btn btn-ghost" href="./">Back to my account</a></p>
</div></section>
<?php portal_close($page);
