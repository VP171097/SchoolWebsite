<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('holidays.view');
$canEdit = can('holidays.manage'); $self = 'holidays.php';
$valid = fn($d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($self, '', 'This page expired. Try again.');
    if (!$canEdit) admin_redirect($self, '', 'Only the office administrator can change the holiday calendar.');
    try {
        $act = (string)($_POST['action'] ?? '');
        if ($act === 'add') {
            $name = trim((string)($_POST['name'] ?? '')); $from = (string)($_POST['from'] ?? ''); $to = (string)($_POST['to'] ?? '') ?: $from; $kind = (string)($_POST['kind'] ?? 'holiday');
            if (mb_strlen($name) < 2 || mb_strlen($name) > 60) throw new RuntimeException('Enter the name of the holiday (2 to 60 letters).');
            if (!$valid($from) || !$valid($to) || $to < $from) throw new RuntimeException('Enter a first day, and a last day that is not before it.');
            if ((strtotime($to) - strtotime($from)) / 86400 > 60) throw new RuntimeException('A holiday can be at most 60 days long.');
            if (!in_array($kind, ['holiday', 'closure'], true)) $kind = 'holiday';
            db()->prepare('INSERT INTO holidays(starts_on, ends_on, name, kind, created_by, created_at) VALUES (?,?,?,?,?,?)')->execute([$from, $to, $name, $kind, staff_actor(), now_utc()]);
            audit(staff_actor(), 'holiday_added', 'holiday', db()->lastInsertId(), "$name $from to $to");
            admin_redirect($self . '?m=' . substr($from, 0, 7), "$name added. Timetables, attendance and the parent calendar now show it as a holiday.");
        }
        if ($act === 'delete') {
            $h = one('SELECT * FROM holidays WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
            if (!$h) throw new RuntimeException('Holiday not found.');
            db()->prepare('DELETE FROM holidays WHERE id = ?')->execute([$h['id']]);
            audit(staff_actor(), 'holiday_deleted', 'holiday', $h['id'], $h['name']);
            admin_redirect($self, $h['name'] . ' was removed from the calendar.');
        }
    } catch (RuntimeException $e) { admin_redirect($self, '', $e->getMessage()); }
}
$m = (string)($_GET['m'] ?? date('Y-m')); if (!preg_match('/^\d{4}-\d{2}$/', $m)) $m = date('Y-m');
[$y, $mo] = array_map('intval', explode('-', $m));
$prev = date('Y-m', strtotime("$m-01 -1 month")); $next = date('Y-m', strtotime("$m-01 +1 month"));
$list = all('SELECT * FROM holidays WHERE ends_on >= ? ORDER BY starts_on', [date('Y-m-d', strtotime('-30 days'))]);
admin_open('Holidays', 'holidays', 'holidays.view'); admin_flash(); $tok = csrf_token();
?>
<style><?= CALENDAR_CSS ?>.subnav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}.subnav a{padding:6px 14px;border-radius:99px;border:1px solid var(--line);background:#fff;color:var(--ink);text-decoration:none}.subnav a.on{background:var(--cobalt);color:#fff;border-color:var(--cobalt)}</style>
<?php if (can('roster.manage')): ?><div class="subnav"><a href="roster.php">Class teachers and cover</a><a href="timetable.php">Timetable (periods)</a><a class="on" href="holidays.php">Holidays</a></div><?php endif; ?>
<p class="mute">Holidays added here are marked automatically in every timetable, close attendance for that day, and appear in the parents' school calendar. Sundays are always closed.</p>
<div class="row" style="margin-bottom:8px"><a class="btn alt" href="?m=<?= $prev ?>">&larr;</a><strong style="min-width:150px;text-align:center"><?= e(date('F Y', strtotime("$m-01"))) ?></strong><a class="btn alt" href="?m=<?= $next ?>">&rarr;</a><a class="btn alt" href="holidays.php">Today</a></div>
<?php render_month_calendar($y, $mo); ?>
<h2>Upcoming and recent holidays</h2>
<div class="wrap"><table><thead><tr><th>Holiday</th><th>Dates</th><th>Type</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($list as $h): ?><tr><td><strong><?= e($h['name']) ?></strong></td><td><?= e(holiday_range_text($h)) ?></td><td><span class="badge <?= $h['kind'] === 'closure' ? 'b-red' : 'b-sun' ?>"><?= $h['kind'] === 'closure' ? 'Unplanned closure' : 'Holiday' ?></span></td>
  <?php if ($canEdit): ?><td><form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><button class="alt" onclick="return confirm('Remove this holiday from the calendar?')">Remove</button></form></td><?php endif; ?></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="4" class="mute">No holidays added yet.</td></tr><?php endif; ?></tbody></table></div>
<?php if ($canEdit): ?><div class="card" style="margin-top:16px"><h3 style="margin-top:0">Add a holiday or closure</h3>
  <form method="post" class="row"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="add">
    <input name="name" placeholder="Name, for example Diwali" required maxlength="60" size="26"><label>First day <input type="date" name="from" required></label><label>Last day <input type="date" name="to"></label>
    <select name="kind"><option value="holiday">Holiday</option><option value="closure">Unplanned closure (weather, emergency)</option></select><button>Add to calendar</button></form>
  <p class="mute" style="margin-bottom:0">Leave "Last day" empty for a single day. After adding a closure, tell the parents from the Messages tab.</p></div><?php endif; ?>
<?php admin_close();
