<?php
/**
 * Fills the database with DUMMY data so every screen can be tried.
 *   php tools/seed.php          add demo data (skips if already seeded)
 *   php tools/seed.php --reset  delete the database first
 * Also creates includes/config.local.php (git-ignored) with demo mode on and admin password "demo123".
 * All names, numbers and amounts below are fictional.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/portal.php';

$root = dirname(__DIR__);
$dbPath = cfg('db_path');
if (in_array('--reset', $argv, true)) { foreach (glob($dbPath . '*') ?: [] as $f) @unlink($f); foreach (glob($root . '/data/docs/*') ?: [] as $f) @unlink($f); echo "Database reset.\n"; }

$local = $root . '/includes/config.local.php';
if (!is_file($local)) {
    file_put_contents($local, "<?php\n// Demo settings created by tools/seed.php. Delete this file before going live.\nreturn [\n  'portal' => ['demo_mode' => true],\n  'admin_password_hash' => " . var_export(password_hash('demo123', PASSWORD_DEFAULT), true) . ",\n];\n");
    echo "Created includes/config.local.php (demo mode, admin password: demo123)\n";
    $GLOBALS['cfg'] = require $root . '/includes/config.php';
}

if (one('SELECT COUNT(*) c FROM guardians')['c'] > 0) { echo "Already seeded. Use --reset to start over.\n"; exit; }

$year = (string)cfg('portal.academic_year');
@mkdir($root . '/data/docs', 0750, true);

/* ---- staff accounts (password demo123 for all) ---- */
foreach ([['Office Administrator', 'admin@vps.demo', 'admin'], ['Admissions Officer', 'admissions@vps.demo', 'admissions'], ['Accountant', 'accounts@vps.demo', 'accountant'], ['Principal', 'principal@vps.demo', 'principal'], ['School Management', 'management@vps.demo', 'management'],
         ['Anita Rao', 'anita@vps.demo', 'teacher'], ['Rakesh Menon', 'rakesh@vps.demo', 'teacher'], ['Meena Joshi', 'meena@vps.demo', 'teacher'], ['Suman Pillai', 'suman@vps.demo', 'teacher']] as [$nm, $em, $rl])
    if (!one('SELECT 1 FROM staff_users WHERE email = ?', [$em])) staff_create($nm, $em, $rl, 'demo123', true); // demo logins are public, so they are shared accounts

/* ---- fee structure (dummy amounts) ---- */
$classes = class_options();
foreach ($classes as $i => $c) {
    $term = $i <= 2 ? 1200000 : ($i <= 7 ? 1400000 : ($i <= 10 ? 1600000 : 1800000));
    $ins = db()->prepare('INSERT INTO fee_structures(academic_year, class_name, head, kind, amount_paise, due_date) VALUES (?,?,?,?,?,?)');
    $ins->execute([$year, $c, 'Admission fee', 'admission', 1000000, '2026-04-01']);
    foreach ([['Term 1 tuition', '2026-04-10'], ['Term 2 tuition', '2026-08-10'], ['Term 3 tuition', '2026-12-10']] as [$h, $d])
        $ins->execute([$year, $c, $h, 'term', $term, $d]);
}

// Next session: admissions are open for 2027-28, so its admission fee and terms exist too.
$ins27 = db()->prepare('INSERT INTO fee_structures(academic_year, class_name, head, kind, amount_paise, due_date) VALUES (?,?,?,?,?,?)');
foreach ($classes as $i => $c) {
    $term = $i <= 2 ? 1300000 : ($i <= 7 ? 1500000 : ($i <= 10 ? 1700000 : 1900000));
    $ins27->execute(['2027-28', $c, 'Admission fee', 'admission', 1100000, '2027-04-01']);
    foreach ([['Term 1 tuition', '2027-04-10'], ['Term 2 tuition', '2027-08-10'], ['Term 3 tuition', '2027-12-10']] as [$h, $d]) $ins27->execute(['2027-28', $c, $h, 'term', $term, $d]);
}

/* ---- helpers ---- */
function g(string $name, string $mobile, string $email = ''): int {
    db()->prepare('INSERT INTO guardians(name, mobile, email, created_at) VALUES (?,?,?,?)')->execute([$name, $mobile, $email ?: null, now_utc()]);
    return (int)db()->lastInsertId();
}
function dob_for(string $class): string { $i = array_search($class, class_options(), true); return (2026 - 3 - $i) . '-' . sprintf('%02d', 1 + ($i * 5) % 12) . '-' . sprintf('%02d', 3 + ($i * 7) % 24); }
function dummy_doc(int $appId, string $kind): void {
    $name = bin2hex(random_bytes(10)) . '.pdf';
    file_put_contents(__DIR__ . '/../data/docs/' . $name, "%PDF-1.1\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 120]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj 4 0 obj<</Length 60>>stream\nBT /F1 14 Tf 20 60 Td (DUMMY " . strtoupper(str_replace('_', ' ', $kind)) . ") Tj ET\nendstream endobj 5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");
    db()->prepare('INSERT INTO documents(application_id, kind, original_name, stored_name, mime, size, verified, uploaded_at) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$appId, $kind, $kind . '.pdf', $name, 'application/pdf', filesize(__DIR__ . '/../data/docs/' . $name), 0, now_utc()]);
}
function app(int $gid, array $f, string $status = 'draft', int $docs = 0): int {
    // Children already in school belong to the current session; applications still being processed are for the open session.
    $id = new_application($gid, in_array($status, ['draft', 'submitted', 'under_review'], true) ? null : (string)cfg('portal.academic_year'));
    $f += ['previous_school' => null, 'notes' => null];
    db()->prepare('UPDATE applications SET child_name=?, dob=?, gender=?, class_applying=?, previous_school=?, father_name=?, mother_name=?, address=?, notes=?, step=? WHERE id=?')
        ->execute([$f['child_name'] ?? null, $f['dob'] ?? null, $f['gender'] ?? null, $f['class_applying'] ?? null, $f['previous_school'], $f['father_name'] ?? null, $f['mother_name'] ?? null, $f['address'] ?? null, $f['notes'], $f['step'] ?? 4, $id]);
    if ($docs) { dummy_doc($id, 'birth_certificate'); if ($docs > 1) dummy_doc($id, 'transfer_certificate'); }
    if ($status !== 'draft') {
        db()->prepare("UPDATE applications SET status = 'submitted', submitted_at = ? WHERE id = ?")->execute([now_utc(), $id]);
        if ($status !== 'submitted') set_app_status($id, 'under_review', 'staff:1');
    }
    return $id;
}
/** Pays an invoice through the same code path a real payment uses, then backdates it. */
function pay(int $invoiceId, int $daysAgo, string $method = 'upi'): void {
    $order = 'order_mock_' . bin2hex(random_bytes(6));
    $inv = one('SELECT * FROM invoices WHERE id = ?', [$invoiceId]);
    db()->prepare('INSERT INTO payments(invoice_id, gateway, order_id, amount_paise, created_at) VALUES (?,?,?,?,?)')->execute([$invoiceId, 'mock', $order, $inv['amount_paise'], now_utc()]);
    $r = complete_payment($order, 'pay_mock_' . bin2hex(random_bytes(6)), (int)$inv['amount_paise'], ['seed' => true], $method);
    $ts = gmdate('Y-m-d H:i:s', time() - $daysAgo * 86400);
    db()->prepare('UPDATE payments SET paid_at = ?, created_at = ? WHERE id = ?')->execute([$ts, $ts, $r['payment_id']]);
    db()->prepare('UPDATE invoices SET paid_at = ? WHERE id = ?')->execute([$ts, $invoiceId]);
    db()->prepare('UPDATE receipts SET issued_at = ? WHERE payment_id = ?')->execute([$ts, $r['payment_id']]);
}
/** A fully enrolled child. $paidTerms = how many term invoices (in order) are already paid. */
function enrolled(int $gid, array $f, int $paidTerms, int $docs = 2): int {
    $appId = app($gid, $f, 'review', $docs);
    $GLOBALS['__as_of'] = date('Y-m-d', strtotime('-260 days')); // pretend they joined at the start of the year
    $inv = offer_admission($appId, 'staff:1');
    pay($inv, 260);
    unset($GLOBALS['__as_of']);
    $sid = (int)one('SELECT id FROM students WHERE application_id = ?', [$appId])['id'];
    $terms = all("SELECT id FROM invoices WHERE student_id = ? AND kind = 'term' ORDER BY due_date", [$sid]);
    for ($i = 0; $i < $paidTerms && $i < count($terms); $i++) pay((int)$terms[$i]['id'], 200 - $i * 100, $i % 2 ? 'card' : 'upi');
    return $sid;
}
$addr = fn(string $s) => "$s, Sector 63, Noida, Uttar Pradesh 201301";

/* ---- the four story families ---- */
$rahul = g('Rahul Verma', '9000000001', 'rahul.verma@example.com');
enrolled($rahul, ['child_name' => 'Aarav Verma', 'dob' => '2017-06-14', 'gender' => 'Male', 'class_applying' => 'Class 3', 'previous_school' => 'Little Steps Preschool', 'father_name' => 'Rahul Verma', 'mother_name' => 'Sunita Verma', 'address' => $addr('B-12 Green Apartments')], 2);
$diya = app($rahul, ['child_name' => 'Diya Verma', 'dob' => '2023-09-02', 'gender' => 'Female', 'class_applying' => 'Nursery', 'father_name' => 'Rahul Verma', 'mother_name' => 'Sunita Verma', 'address' => $addr('B-12 Green Apartments')], 'review', 1);
offer_admission($diya, 'staff:1', date('Y-m-d', strtotime('+5 days')));

$priya = g('Priya Singh', '9000000002');
app($priya, ['child_name' => 'Kabir Singh', 'dob' => '2021-02-11', 'gender' => 'Male', 'class_applying' => 'UKG', 'step' => 2], 'draft');

$amit = g('Amit Sharma', '9000000003', 'amit.sharma@example.com');
app($amit, ['child_name' => 'Ishita Sharma', 'dob' => '2014-11-23', 'gender' => 'Female', 'class_applying' => 'Class 6', 'previous_school' => 'City Public School, Noida', 'father_name' => 'Amit Sharma', 'mother_name' => 'Kavita Sharma', 'address' => $addr('C-44 Lotus Homes'), 'notes' => 'Needs school bus facility.'], 'submitted', 2);

$neha = g('Neha Gupta', '9000000004');
app($neha, ['child_name' => 'Rohan Gupta', 'dob' => '2019-04-05', 'gender' => 'Male', 'class_applying' => 'Class 1', 'father_name' => 'Manoj Gupta', 'mother_name' => 'Neha Gupta', 'address' => $addr('D-7 Skyline Towers')], 'review', 1);
enrolled($neha, ['child_name' => 'Meera Gupta', 'dob' => '2012-12-19', 'gender' => 'Female', 'class_applying' => 'Class 8', 'previous_school' => 'Delhi Model School', 'father_name' => 'Manoj Gupta', 'mother_name' => 'Neha Gupta', 'address' => $addr('D-7 Skyline Towers')], 1);

/* ---- more students so the office lists look real ---- */
$rows = [
  ['Anil Kapoor','Arjun Kapoor','Male','Nursery',3], ['Pooja Mehta','Anaya Mehta','Female','LKG',3], ['Sanjay Rao','Vihaan Rao','Male','UKG',2],
  ['Farah Khan','Zoya Khan','Female','Class 1',3], ['Deepak Joshi','Advait Joshi','Male','Class 2',1], ['Ritu Malhotra','Saanvi Malhotra','Female','Class 3',3],
  ['Vikram Chauhan','Reyansh Chauhan','Male','Class 4',2], ['Anjali Nair','Myra Nair','Female','Class 5',0], ['Harpreet Kaur','Jasleen Kaur','Female','Class 6',3],
  ['Suresh Yadav','Dev Yadav','Male','Class 7',2], ['Lata Iyer','Tara Iyer','Female','Class 9',1], ['Imran Siddiqui','Ayaan Siddiqui','Male','Class 10',3],
  ['Mohit Bansal','Kavya Bansal','Female','Class 3',2], ['Seema Tiwari','Yash Tiwari','Male','Class 3',3],
];
foreach ($rows as $k => [$parent, $child, $gender, $class, $paid]) {
    $gid = g($parent, '90000001' . sprintf('%02d', $k));
    enrolled($gid, ['child_name' => $child, 'dob' => dob_for($class), 'gender' => $gender, 'class_applying' => $class, 'father_name' => $parent, 'mother_name' => 'Family member', 'address' => $addr('Block ' . chr(65 + $k))], $paid, 1);
}

/* ---- holiday calendar (demo dates; the office enters the real ones) ---- */
$hIns = db()->prepare('INSERT INTO holidays(starts_on, ends_on, name, kind, created_by, created_at) VALUES (?,?,?,?,?,?)');
foreach ([['2026-08-15', '2026-08-15', 'Independence Day', 'holiday'], ['2026-10-02', '2026-10-02', 'Gandhi Jayanti', 'holiday'], ['2026-11-08', '2026-11-09', 'Diwali', 'holiday'],
          ['2026-12-25', '2026-12-25', 'Christmas', 'holiday'], ['2026-12-28', '2027-01-01', 'Winter break', 'holiday'], ['2027-01-26', '2027-01-26', 'Republic Day', 'holiday'], ['2027-03-22', '2027-03-22', 'Holi', 'holiday'],
          [date('Y-m-d', strtotime('+3 days')), date('Y-m-d', strtotime('+3 days')), 'Annual Sports Day (no classes)', 'holiday']] as [$a, $b, $n, $k]) $hIns->execute([$a, $b, $n, $k, 'seed', now_utc()]);

/* ---- timetable: a few periods for the demo teachers (the office fills in the rest) ---- */
$ttIns = db()->prepare('INSERT OR IGNORE INTO timetable_slots(academic_year, class_name, section, day_no, period_no, subject, staff_id, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?)');
$ttPlan = [ // email => [[class, period, subject, [days]], ...]
    'anita@vps.demo'  => [['Class 3', 1, 'English', [1,2,3,4,5,6]], ['Class 3', 4, 'EVS', [1,2,3,4,5]], ['Class 4', 2, 'Maths', [1,3,5]], ['Class 4', 5, 'English', [2,4]]],
    'rakesh@vps.demo' => [['Class 1', 1, 'Maths', [1,2,3,4,5,6]], ['Class 2', 2, 'English', [1,2,3,4,5]], ['Class 1', 4, 'Hindi', [1,3,5]], ['Class 2', 5, 'Maths', [2,4,6]]],
    'meena@vps.demo'  => [['Class 6', 1, 'Science', [1,2,3,4,5]], ['Class 7', 2, 'Science', [1,2,3,4,5]], ['Class 6', 4, 'Maths', [1,3,5]], ['Class 7', 5, 'Maths', [2,4,6]]],
    'suman@vps.demo'  => [['Nursery', 1, 'Rhymes and play', [1,2,3,4,5,6]], ['LKG', 2, 'Reading readiness', [1,2,3,4,5]], ['UKG', 3, 'Numbers', [1,2,3,4,5]]],
];
foreach ($ttPlan as $em => $items) {
    $sid = (int)one('SELECT id FROM staff_users WHERE email = ?', [$em])['id'];
    foreach ($items as [$cls, $per, $sub, $days]) foreach ($days as $d) $ttIns->execute([$year, $cls, 'A', $d, $per, $sub, $sid, 'seed', now_utc()]);
}

/* ---- teacher roster and attendance history ---- */
$tid = fn(string $em) => (int)one('SELECT id FROM staff_users WHERE email = ?', [$em])['id'];
$yStart = year_start($year) . '-04-01'; $yEnd = (year_start($year) + 1) . '-03-31';
$roster = ['suman@vps.demo' => ['Nursery', 'LKG', 'UKG'], 'rakesh@vps.demo' => ['Class 1', 'Class 2'], 'anita@vps.demo' => ['Class 3'], 'meena@vps.demo' => ['Class 6', 'Class 7']];
$teacherOf = [];
foreach ($roster as $em => $cl) foreach ($cl as $c) {
    db()->prepare("INSERT INTO teacher_assignments(staff_id, academic_year, class_name, section, kind, starts_on, ends_on, created_by, created_at) VALUES (?,?,?,?, 'class_teacher', ?,?,?,?)")->execute([$tid($em), $year, $c, 'A', $yStart, $yEnd, 'staff:1', now_utc()]);
    $teacherOf[$c] = $tid($em);
}
mt_srand(7); $todayD = date('Y-m-d');
$kids = all('SELECT s.id, ce.class_name, ce.section FROM students s JOIN class_enrollments ce ON ce.student_id = s.id AND ce.academic_year = ?', [$year]);
for ($i = 40; $i >= 1; $i--) {
    $d = date('Y-m-d', strtotime("-$i days")); if (date('N', strtotime($d)) === '7' || $d < $yStart) continue;
    $seen = [];
    foreach ($kids as $k) {
        $by = $teacherOf[$k['class_name']] ?? $tid('suman@vps.demo'); $r = mt_rand(1, 100); $st = $r <= 4 ? 'absent' : ($r <= 7 ? 'late' : 'present');
        db()->prepare('INSERT INTO attendance(student_id, on_date, status, marked_by, marked_at) VALUES (?,?,?,?,?)')->execute([$k['id'], $d, $st, $by, $d . ' 03:20:00']);
        $seen[$k['class_name'] . '|' . $k['section']] = $by;
    }
    foreach ($seen as $key => $by) { [$c, $sec] = explode('|', $key); db()->prepare('INSERT INTO attendance_registers(academic_year, class_name, section, on_date, marked_by, submitted_at) VALUES (?,?,?,?,?,?)')->execute([$year, $c, $sec, $d, $by, $d . ' 03:20:00']); }
}
if (date('N') !== '7') {
    db()->prepare('INSERT INTO teacher_absences(staff_id, on_date, reason, marked_by, created_at) VALUES (?,?,?,?,?)')->execute([$tid('meena@vps.demo'), $todayD, 'Not well', 'staff:' . $tid('meena@vps.demo'), now_utc()]);
    foreach (['Class 1', 'Class 2'] as $c) {   // Rakesh has already taken today's registers; Anita's class and Meena's classes are still open
        foreach (class_roster($c, 'A', $year) as $st) db()->prepare('INSERT OR REPLACE INTO attendance(student_id, on_date, status, marked_by, marked_at) VALUES (?,?,?,?,?)')->execute([$st['id'], $todayD, 'present', $teacherOf[$c], now_utc()]);
        db()->prepare('INSERT INTO attendance_registers(academic_year, class_name, section, on_date, marked_by, submitted_at) VALUES (?,?,?,?,?,?)')->execute([$year, $c, 'A', $todayD, $teacherOf[$c], now_utc()]);
    }
}

/* ---- a not-selected application and a few enquiries ---- */
$kg = g('Karan Arora', '9000000020');
$rej = app($kg, ['child_name' => 'Nikhil Arora', 'dob' => '2011-01-30', 'gender' => 'Male', 'class_applying' => 'Class 9', 'father_name' => 'Karan Arora', 'mother_name' => 'Rekha Arora', 'address' => $addr('E-2 Palm Court')], 'review', 1);
set_app_status($rej, 'rejected', 'staff:1', 'No seat available in Class 9 this year. Welcome to apply again next year.');
foreach ([['Sheetal Jain','9000000031','Class 2','Would like to visit on Saturday.'],['Rakesh Pillai','9000000032','Nursery',''],['Gita Bose','9000000033','Class 5','Asked about bus routes.'],['Tarun Dutta','9000000034','LKG','']] as [$n,$p,$c,$m])
    db()->prepare('INSERT INTO enquiries(parent_name, phone, class_applying, message, source) VALUES (?,?,?,?,?)')->execute([$n,$p,$c,$m ?: null,'seed']);

$n = fn($t) => one("SELECT COUNT(*) c FROM $t")['c'];
echo "Seeded: {$n('guardians')} parents, {$n('applications')} applications, {$n('students')} students, {$n('invoices')} invoices, {$n('payments')} payments, {$n('receipts')} receipts.\n";
echo "Parent demo logins (mobile, OTP 123456): 9000000001 (Rahul, has a due fee and an offer), 9000000002 (draft), 9000000003 (submitted), 9000000004 (review + enrolled)\n";
echo "Staff demo logins at /admin/ (password demo123): admin@vps.demo, admissions@vps.demo, accounts@vps.demo, principal@vps.demo, management@vps.demo, and teachers anita@, rakesh@, meena@, suman@vps.demo\n";
