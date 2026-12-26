<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('timetable.view');
$me = staff_user(); $isTeacher = $me['role'] === 'teacher'; $canEdit = can('timetable.manage');
$year = (string)cfg('portal.academic_year'); $tok = csrf_token();
$teachers = all("SELECT id, name FROM staff_users WHERE role = 'teacher' AND active = 1 ORDER BY name");
$sections = (array)cfg('portal.sections');
$view = $isTeacher ? 'teacher' : ((string)($_GET['view'] ?? 'class') === 'teacher' ? 'teacher' : 'class');
$class = (string)($_GET['class'] ?? $_POST['class'] ?? 'Class 3'); $sec = (string)($_GET['section'] ?? $_POST['section'] ?? $sections[0]);
if (!in_array($class, class_options(), true)) $class = 'Class 3';
if (!in_array($sec, $sections, true)) $sec = $sections[0];
$tid = $isTeacher ? (int)$me['id'] : (int)($_GET['teacher'] ?? ($teachers[0]['id'] ?? 0));
$self = 'timetable.php?' . ($view === 'teacher' && !$isTeacher ? "view=teacher&teacher=$tid" : 'class=' . urlencode($class) . '&section=' . urlencode($sec));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) admin_redirect($self, '', 'This page expired. Try again.');
    if (!$canEdit) admin_redirect($self, '', 'Only the office administrator can change the timetable.');
    $act = (string)($_POST['action'] ?? '');
    if ($act === 'save') {
        $r = tt_save_class($year, $class, $sec, (array)($_POST['c'] ?? []), staff_actor());
        if ($r['ok']) admin_redirect($self, "Timetable saved for $class-$sec: {$r['count']} periods a week.");
        $_SESSION['tt_errors'] = $r['errors']; $_SESSION['tt_post'] = (array)($_POST['c'] ?? []);
        admin_redirect($self, '', 'Nothing was saved. Please fix the points below.');
    }
    if ($act === 'periods') {
        $ok = true; $ups = db()->prepare('UPDATE timetable_periods SET starts = ?, ends = ? WHERE period_no = ?');
        foreach ((array)($_POST['p'] ?? []) as $no => $t) {
            $a = (string)($t['starts'] ?? ''); $b = (string)($t['ends'] ?? '');
            if (!preg_match('/^\d{2}:\d{2}$/', $a) || !preg_match('/^\d{2}:\d{2}$/', $b) || $b <= $a) { $ok = false; break; }
            $ups->execute([$a, $b, (int)$no]);
        }
        admin_redirect($self, $ok ? 'Period times saved.' : '', $ok ? '' : 'Each period needs a start time and a later end time.');
    }
    admin_redirect($self);
}
$errors = $_SESSION['tt_errors'] ?? []; $post = $_SESSION['tt_post'] ?? []; unset($_SESSION['tt_errors'], $_SESSION['tt_post']);
$periods = tt_periods();
$weekReq = (string)($_GET['week'] ?? ''); $weekStart = preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekReq) ? date('Y-m-d', strtotime('monday this week', strtotime($weekReq))) : date('Y-m-d', strtotime('monday this week'));
admin_open('Timetable', 'timetable', 'timetable.view'); admin_flash();

/** With $weekStart (a Monday) the columns show real dates and any holiday; without it, it is the repeating weekly pattern. */
function tt_week_table(array $periods, callable $cell, ?string $weekStart = null): void {
    $hol = $weekStart ? holiday_map($weekStart, date('Y-m-d', strtotime($weekStart . ' +5 days'))) : [];
    $dateOf = fn(int $dn) => date('Y-m-d', strtotime($weekStart . ' +' . ($dn - 1) . ' days'));
    echo '<div class="wrap"><table class="tt"><thead><tr><th>Period</th>';
    foreach (TT_DAYS as $dn => $d) {
        $h = $weekStart ? ($hol[$dateOf($dn)] ?? null) : null;
        echo '<th' . ($h ? ' class="holcol"' : '') . '>' . e($d) . ($weekStart ? '<small>' . e(date('j M', strtotime($dateOf($dn)))) . '</small>' : '') . ($h ? '<small class="holname">' . e($h['name']) . '</small>' : '') . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($periods as $p) {
        echo '<tr><th class="per">' . (int)$p['period_no'] . '<small>' . e(tt_time($p['starts']) . ' to ' . tt_time($p['ends'])) . '</small></th>';
        foreach (TT_DAYS as $dn => $_) {
            $isHol = $weekStart && isset($hol[$dateOf($dn)]);
            echo '<td' . ($isHol ? ' class="holcol"' : '') . '>' . ($isHol ? '<span class="free">Holiday</span>' : $cell($dn, (int)$p['period_no'])) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
function tt_week_nav(string $base, string $weekStart): void {
    $sep = str_contains($base, '?') ? '&' : '?'; $thisMon = date('Y-m-d', strtotime('monday this week'));
    echo '<div class="row" style="margin:0 0 10px"><a class="btn alt" href="' . e($base . $sep . 'week=' . date('Y-m-d', strtotime($weekStart . ' -7 days'))) . '">&larr; Previous week</a><strong>' . e(date('j M', strtotime($weekStart))) . ' to ' . e(date('j M Y', strtotime($weekStart . ' +5 days'))) . '</strong>'
        . '<a class="btn alt" href="' . e($base . $sep . 'week=' . date('Y-m-d', strtotime($weekStart . ' +7 days'))) . '">Next week &rarr;</a>' . ($weekStart !== $thisMon ? '<a class="btn alt" href="' . e($base . $sep . 'week=' . $thisMon) . '">This week</a>' : '') . '</div>';
}
?>
<style>
.tt th small{display:block;font-weight:400;color:var(--muted)}.tt th.holcol,.tt td.holcol{background:#fff1c2}.tt th small.holname{color:#6b4a00;font-weight:600}.tt th.per{width:92px;background:var(--mist)}.tt th.per small{display:block;font-weight:400;color:var(--muted)}.tt td{min-width:128px;padding:6px}.tt select,.tt input{width:100%;box-sizing:border-box;margin:0 0 4px;padding:5px 7px;font-size:13px}
.tt .slot{background:#eef3ff;border-radius:8px;padding:6px 8px}.tt .slot b{display:block}.tt .slot small{color:var(--muted)}.tt .free{color:#9aa5c8}.tt td.has select{background:#eef3ff;border-color:#b9c5ea}
.subnav{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}.subnav a{padding:6px 14px;border-radius:99px;border:1px solid var(--line);background:#fff;color:var(--ink);text-decoration:none}.subnav a.on{background:var(--cobalt);color:#fff;border-color:var(--cobalt)}
</style>
<?php if (!$isTeacher && can('roster.manage')): ?><div class="subnav"><a href="roster.php">Class teachers and cover</a><a class="on" href="timetable.php">Timetable (periods)</a><a href="holidays.php">Holidays</a></div><?php endif; ?>

<?php if ($isTeacher): $grid = tt_teacher_grid($year, $tid); ?>
  <p class="mute">Your week. Each box shows the class and the subject you teach in that period. Holidays are marked automatically. Only you and the office can see this.</p>
  <?php tt_week_nav('timetable.php', $weekStart); tt_week_table($periods, function ($d, $p) use ($grid) { $s = $grid[$d][$p] ?? null; return $s ? '<div class="slot"><b>' . e($s['class_name'] . '-' . $s['section']) . '</b><small>' . e($s['subject']) . '</small></div>' : '<span class="free">Free</span>'; }, $weekStart); ?>
  <?php if (!$grid): ?><p class="alert info">The office has not added your periods yet.</p><?php endif; ?>
<?php else: ?>
  <div class="subnav"><a class="<?= $view === 'class' ? 'on' : '' ?>" href="timetable.php?view=class">By class</a><a class="<?= $view === 'teacher' ? 'on' : '' ?>" href="timetable.php?view=teacher">By teacher</a></div>
  <?php if ($view === 'class'): $grid = tt_class_grid($year, $class, $sec); $busy = tt_busy_elsewhere($year, $class, $sec); ?>
    <form method="get" class="row" style="margin-bottom:12px"><input type="hidden" name="view" value="class"><strong>Class</strong>
      <select name="class" onchange="this.form.submit()"><?php foreach (class_options() as $c): ?><option <?= $c === $class ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
      <select name="section" onchange="this.form.submit()"><?php foreach ($sections as $s): ?><option <?= $s === $sec ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><noscript><button>Show</button></noscript></form>
    <?php if ($errors): ?><div class="alert bad"><strong>Please fix:</strong><ul style="margin:6px 0 0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($canEdit): ?>
    <p class="mute">Pick the teacher and type the subject for each period. A teacher who is already teaching another class at that time is shown greyed out, so nobody is booked twice. Leave a period empty for a free period.</p>
    <form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="class" value="<?= e($class) ?>"><input type="hidden" name="section" value="<?= e($sec) ?>">
      <?php tt_week_table($periods, function ($d, $p) use ($grid, $busy, $teachers, $post) {
          $cur = $post[$d][$p] ?? null; $sid = $cur ? (int)($cur['staff'] ?? 0) : (int)($grid[$d][$p]['staff_id'] ?? 0); $sub = $cur ? (string)($cur['subject'] ?? '') : (string)($grid[$d][$p]['subject'] ?? '');
          $h = '<select name="c[' . $d . '][' . $p . '][staff]" data-d="' . $d . '" data-p="' . $p . '"><option value="0">Free</option>';
          foreach ($teachers as $t) { $where = $busy[$d][$p][(int)$t['id']] ?? null; $h .= '<option value="' . (int)$t['id'] . '"' . ($sid === (int)$t['id'] ? ' selected' : '') . ($where ? ' disabled' : '') . '>' . e($t['name']) . ($where ? ' (in ' . e($where) . ')' : '') . '</option>'; }
          return $h . '</select><input name="c[' . $d . '][' . $p . '][subject]" value="' . e($sub) . '" placeholder="Subject" maxlength="40">';
      }); ?>
      <div class="row" style="margin-top:12px"><button>Save timetable for <?= e($class) ?>-<?= e($sec) ?></button><button type="button" class="alt" id="copymon">Copy Monday to all days</button><button type="button" class="alt" id="clearall">Clear all</button></div>
    </form>
    <script>
    document.getElementById("copymon").addEventListener("click",function(){document.querySelectorAll('select[data-d="1"]').forEach(function(s){var p=s.dataset.p,sub=document.querySelector('input[name="c[1]['+p+'][subject]"]').value;for(var d=2;d<=6;d++){var t=document.querySelector('select[data-d="'+d+'"][data-p="'+p+'"]'),i=document.querySelector('input[name="c['+d+']['+p+'][subject]"]');for(var k=0;k<t.options.length;k++){if(t.options[k].value===s.value&&!t.options[k].disabled){t.value=s.value;}}if(s.value==="0")t.value="0";i.value=sub;}});});
    document.getElementById("clearall").addEventListener("click",function(){document.querySelectorAll("select[data-d]").forEach(function(s){s.value="0"});document.querySelectorAll('input[name$="[subject]"]').forEach(function(i){i.value=""});});
    </script>
    <?php else: ?>
      <?php tt_week_nav('timetable.php?class=' . urlencode($class) . '&section=' . urlencode($sec), $weekStart); tt_week_table($periods, function ($d, $p) use ($grid) { $s = $grid[$d][$p] ?? null; return $s ? '<div class="slot"><b>' . e($s['subject']) . '</b><small>' . e($s['teacher']) . '</small></div>' : '<span class="free">Free</span>'; }, $weekStart); ?>
    <?php endif; ?>

    <?php if ($canEdit): ?><div class="card" style="margin-top:18px"><h3 style="margin-top:0">Period times</h3><p class="mute">The same times apply to every class.</p>
      <form method="post"><input type="hidden" name="csrf" value="<?= e($tok) ?>"><input type="hidden" name="action" value="periods"><input type="hidden" name="class" value="<?= e($class) ?>"><input type="hidden" name="section" value="<?= e($sec) ?>">
        <div class="row"><?php foreach ($periods as $p): ?><label>Period <?= (int)$p['period_no'] ?><br><input type="time" name="p[<?= (int)$p['period_no'] ?>][starts]" value="<?= e($p['starts']) ?>" required> <input type="time" name="p[<?= (int)$p['period_no'] ?>][ends]" value="<?= e($p['ends']) ?>" required></label><?php endforeach; ?></div>
        <p style="margin-bottom:0"><button class="alt">Save period times</button></p></form></div><?php endif; ?>
  <?php else: $grid = tt_teacher_grid($year, $tid); $count = array_sum(array_map('count', $grid)); ?>
    <form method="get" class="row" style="margin-bottom:12px"><input type="hidden" name="view" value="teacher"><strong>Teacher</strong>
      <select name="teacher" onchange="this.form.submit()"><?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)$t['id'] === $tid ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select><noscript><button>Show</button></noscript>
      <span class="mute"><?= (int)$count ?> periods a week</span></form>
    <p class="mute">The chosen teacher's week, with holidays marked. To change it, open the class under "By class".</p>
    <?php tt_week_nav('timetable.php?view=teacher&teacher=' . $tid, $weekStart); tt_week_table($periods, function ($d, $p) use ($grid) { $s = $grid[$d][$p] ?? null; return $s ? '<div class="slot"><b><a href="timetable.php?class=' . urlencode($s['class_name']) . '&section=' . urlencode($s['section']) . '">' . e($s['class_name'] . '-' . $s['section']) . '</a></b><small>' . e($s['subject']) . '</small></div>' : '<span class="free">Free</span>'; }); ?>
  <?php endif; ?>
<?php endif; ?>
<?php admin_close();
