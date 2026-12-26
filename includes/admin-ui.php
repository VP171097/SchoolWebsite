<?php
declare(strict_types=1);
require_once __DIR__ . '/portal.php';
require_once __DIR__ . '/portal-layout.php'; // status_badge()
require_once __DIR__ . '/timetable.php';

function admin_guard(string $perm = ''): void {
    start_session();
    header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
    if (!is_staff()) { header('Location: index.php'); exit; }
    if ($perm !== '' && !can($perm)) {
        http_response_code(403);
        $u = staff_user();
        exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Not allowed</title><body style="font:16px system-ui;max-width:520px;margin:12vh auto;padding:0 20px"><h1>This page is not available to your role</h1><p>You are signed in as ' . e($u['name']) . ' (' . e(STAFF_ROLES[$u['role']][0]) . '). Ask the office administrator if you need access.</p><p><a href="' . e(STAFF_HOME[$u['role']] ?? 'index.php') . '">Back to your home page</a></p></body>');
    }
}
function admin_open(string $title, string $active, string $perm = ''): void {
    admin_guard($perm);
    $u = staff_user();
    $tabs = [
        'reports' => ['reports.php', 'Reports', 'reports.view'], 'enquiries' => ['enquiries.php', 'Enquiries', 'enquiries.view'],
        'applications' => ['applications.php', 'Applications', 'applications.view'], 'students' => ['students.php', 'Students', 'students.view'],
        'payments' => ['payments.php', 'Payments', 'payments.view'],
        'myclasses' => ['attendance.php', 'My classes', 'attendance.mark'], 'attview' => ['attendance-overview.php', 'Attendance', 'attendance.view'],
        'roster' => ['roster.php', 'Teacher roster', 'roster.manage'], 'timetable' => ['timetable.php', 'Timetable', 'timetable.tab'], 'holidays' => ['holidays.php', 'Holidays', 'holidays.tab'], 'messages' => ['messages.php', 'Messages', 'messages.send'], 'staff' => ['users.php', 'Staff', 'users.manage'],
    ];
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($title) ?> | Admissions desk</title>
<style>
:root{--ink:#101b3d;--cobalt:#2f4bff;--mist:#eef3ff;--line:#d9e1f5;--paper:#fafbff;--muted:#4a5680}
*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,sans-serif;color:var(--ink);background:var(--paper)}
header.top{background:var(--ink);color:#fff;padding:10px 20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:nowrap}@media(max-width:1250px){header.top{flex-wrap:wrap}}
header.top a{color:#cdd8ff;text-decoration:none}header.top a.brand{display:flex;align-items:center;gap:10px;color:#fff;white-space:nowrap}header.top a.brand img{border-radius:8px;background:#fff}header.top a.brand span{line-height:1.2}header.top a.brand small{display:block;opacity:.7;font-size:.78rem}header.top .who{display:flex;align-items:center;gap:12px;white-space:nowrap;font-size:.9rem;line-height:1.2}header.top .who small{display:block;opacity:.7}header.top nav{display:flex;gap:2px;flex-wrap:nowrap}@media(max-width:1250px){header.top nav{flex-wrap:wrap}}header.top nav a{padding:8px 11px;white-space:nowrap;border-radius:99px}header.top nav a.on{background:#fff;color:var(--ink);font-weight:600}
main{max-width:1200px;margin:0 auto;padding:20px}h1{font-size:1.5rem;margin:0 0 16px}h2{font-size:1.1rem;margin:24px 0 10px}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 16px}.chips a{padding:6px 12px;border-radius:99px;background:var(--mist);color:var(--ink);text-decoration:none;border:1px solid var(--line)}.chips a.on{background:var(--cobalt);color:#fff;border-color:var(--cobalt)}
table{width:100%;border-collapse:collapse;background:#fff;border:1px solid var(--line);border-radius:10px;overflow:hidden}th,td{padding:10px 12px;text-align:left;vertical-align:top;border-bottom:1px solid var(--line)}th{background:var(--mist);font-size:13px}
.wrap{overflow-x:auto}.card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:16px 18px;margin-bottom:16px}
select,button,input,textarea{font:inherit;padding:8px 10px;border-radius:8px;border:1px solid var(--line)}button,.btn{background:var(--cobalt);color:#fff;border:1px solid var(--cobalt);cursor:pointer;text-decoration:none;display:inline-block;border-radius:8px;padding:8px 12px}
button.alt,.btn.alt{background:#fff;color:var(--ink);border-color:var(--line)}button.danger{background:#b3261e;border-color:#b3261e}
.badge{display:inline-block;padding:2px 10px;border-radius:99px;font-size:12px;font-weight:600}.b-grey{background:#e8ebf5;color:#38426b}.b-blue{background:#dfe8ff;color:#1f33c4}.b-sun{background:#fff1c2;color:#6b4a00}.b-green{background:#d7f5ea;color:#0b5c45}.b-red{background:#ffe3e7;color:#8e1229}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}.kpi{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px}.kpi b{display:block;font-size:1.5rem}.kpi span{color:var(--muted);font-size:13px}
dl.kv{display:grid;grid-template-columns:150px 1fr;gap:6px 14px;margin:0}dl.kv dt{color:var(--muted)}dl.kv dd{margin:0}
.alert{padding:10px 14px;border-radius:10px;margin-bottom:10px}.alert.ok{background:#d7f5ea;color:#0b5c45}.alert.bad{background:#ffe3e7;color:#8e1229}.alert.info{background:#dfe8ff;color:#1f33c4}
.mute{color:var(--muted)}.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}form.inline{display:inline}
.payform summary{cursor:pointer;font-weight:600;color:var(--cobalt)}.payform form{display:grid;gap:10px;background:#f4f7ff;border:1px solid var(--line);border-radius:12px;padding:14px;margin-top:8px;max-width:380px}
.payform label{display:grid;gap:4px;font-size:.85rem}.payform label.check{display:flex;gap:8px;align-items:flex-start}.payform label.check input{margin-top:3px}.payform input,.payform select{width:100%;box-sizing:border-box}.payform label.check input{width:auto}
</style></head><body>
<header class="top"><a class="brand" href="<?= e(STAFF_HOME[$u['role']] ?? 'reports.php') ?>"><img src="../assets/img/logo.png" width="44" height="44" alt=""><span><strong><?= e(cfg('school.name')) ?></strong><small>School desk</small></span></a>
  <nav><?php foreach ($tabs as $k => [$href, $l, $pm]): if (!can($pm)) continue; ?><a href="<?= $href ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= $l ?></a><?php endforeach; ?></nav>
  <span class="who"><span><?= e($u['name']) ?><small><?= e(STAFF_ROLES[$u['role']][0]) ?></small></span><?php if (empty($u['shared'])): ?><a href="password.php">Change password</a><?php endif; ?><a href="index.php?logout=1">Sign out</a></span></header>
<main><h1><?= e($title) ?></h1>
<?php }
function admin_close(): void { echo "</main></body></html>"; }
function admin_flash(): void {
    if (!empty($_GET['ok'])) echo '<p class="alert ok" role="status">' . e((string)$_GET['ok']) . '</p>';
    if (!empty($_GET['err'])) echo '<p class="alert bad" role="alert">' . e((string)$_GET['err']) . '</p>';
}
function admin_redirect(string $to, string $ok = '', string $err = ''): never {
    header('Location: ' . $to . (str_contains($to, '?') ? '&' : '?') . http_build_query(array_filter(['ok' => $ok, 'err' => $err]))); exit;
}

/** The form staff use to record a payment after checking it in Razorpay, the bank statement or the cash book. */
function office_payment_form(array $inv, string $tok, array $hidden, string $label = 'Record payment'): void {
    $id = 'pf' . (int)$inv['id'];
    echo '<details class="payform"><summary>' . e($label) . '</summary><form method="post" class="stack">';
    echo '<input type="hidden" name="csrf" value="' . e($tok) . '"><input type="hidden" name="action" value="offline"><input type="hidden" name="invoice_id" value="' . (int)$inv['id'] . '">';
    foreach ($hidden as $k => $v) echo '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';
    echo '<p class="mute" style="margin:0">Invoice <b>' . e($inv['invoice_no']) . '</b> | ' . e($inv['head']) . ' | <b>' . e(inr((int)$inv['amount_paise'])) . '</b></p>';
    echo '<label>Received by<select name="method" required>';
    foreach (OFFICE_PAY_METHODS as $k => $v) echo '<option value="' . e($k) . '">' . e($v) . '</option>';
    echo '</select></label>';
    echo '<label>Transaction number<input name="ref" placeholder="UPI ref, UTR, Razorpay pay_ id or cheque no." autocomplete="off"></label>';
    echo '<label>Name on the payment<input name="payer" required placeholder="Name of the person who paid"></label>';
    echo '<label>Amount received (Rs)<input name="amount" required inputmode="decimal" value="' . e(number_format((int)$inv['amount_paise'] / 100, 2, '.', '')) . '"></label>';
    echo '<label>Note (optional)<input name="note" maxlength="200"></label>';
    echo '<label class="check"><input type="checkbox" name="checked" value="1" required> I checked the name, amount and transaction number in Razorpay or the bank statement.</label>';
    echo '<button class="alt" type="submit">Record payment and issue receipt</button></form></details>';
}
