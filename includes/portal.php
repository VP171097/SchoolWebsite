<?php
declare(strict_types=1);
/**
 * Portal business rules: numbering, OTP login, applications, invoices, enrollment, payments.
 * Money is always integer paise. Every state change that matters is written to audit_log.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/gateway.php';

/* ---------- small helpers ---------- */

function now_utc(): string { return gmdate('Y-m-d H:i:s'); }

function ist(?string $utc, string $fmt = 'd M Y, g:i a'): string {
    if (!$utc) return '';
    $d = new DateTime($utc, new DateTimeZone('UTC'));
    return $d->setTimezone(new DateTimeZone('Asia/Kolkata'))->format($fmt);
}

function fmt_date(?string $ymd): string { return $ymd ? date('d M Y', strtotime($ymd)) : ''; }

/** 1234567 paise => ₹12,345.67 with Indian digit grouping. */
function inr(int $paise): string {
    $neg = $paise < 0; $paise = abs($paise);
    $rupees = intdiv($paise, 100); $p = $paise % 100;
    $s = (string)$rupees;
    if (strlen($s) > 3) { $last = substr($s, -3); $rest = substr($s, 0, -3); $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last; }
    return ($neg ? '-' : '') . '₹' . $s . ($p ? sprintf('.%02d', $p) : '');
}

function tx(callable $fn) {
    $pdo = db();
    if ($pdo->inTransaction()) return $fn();
    $pdo->beginTransaction();
    try { $r = $fn(); $pdo->commit(); return $r; }
    catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}

function next_number(string $counter): int {
    return (int)tx(function () use ($counter) {
        $pdo = db();
        $pdo->prepare('INSERT OR IGNORE INTO counters(name, value) VALUES (?, 0)')->execute([$counter]);
        $pdo->prepare('UPDATE counters SET value = value + 1 WHERE name = ?')->execute([$counter]);
        $q = $pdo->prepare('SELECT value FROM counters WHERE name = ?'); $q->execute([$counter]);
        return (int)$q->fetchColumn();
    });
}

function audit(string $actor, string $action, string $entity, $id, string $detail = ''): void {
    db()->prepare('INSERT INTO audit_log(at, actor, action, entity, entity_id, detail) VALUES (?,?,?,?,?,?)')
        ->execute([now_utc(), $actor, $action, $entity, (string)$id, $detail]);
}

function one(string $sql, array $args = []): ?array {
    $q = db()->prepare($sql); $q->execute($args); $r = $q->fetch(); return $r ?: null;
}
function all(string $sql, array $args = []): array {
    $q = db()->prepare($sql); $q->execute($args); return $q->fetchAll();
}

function year_start(string $academicYear): int { return (int)substr($academicYear, 0, 4); }

const APP_STATUS = [
    'draft' => 'Draft', 'submitted' => 'Submitted', 'under_review' => 'Under review',
    'offered' => 'Seat offered', 'accepted' => 'Enrolled', 'rejected' => 'Not selected',
];

/* ---------- parent login (mobile + OTP) ---------- */

function send_sms(string $mobile, string $text): void {
    // Plug in MSG91 / Twilio here. Until then messages are written to a log so nothing is lost.
    @file_put_contents(__DIR__ . '/../data/sms.log', date('c') . " $mobile $text\n", FILE_APPEND | LOCK_EX);
}

/** @return array{ok:bool,error?:string,demo_code?:string} */
function otp_send(string $mobile): array {
    $recent = one('SELECT COUNT(*) c FROM otp_codes WHERE mobile = ? AND created_at > ?', [$mobile, time() - 3600]);
    if ((int)$recent['c'] >= 5) return ['ok' => false, 'error' => 'Too many codes requested. Please wait a while or call the school office.'];
    $code = cfg('portal.demo_mode') ? '123456' : (string)random_int(100000, 999999);
    db()->prepare('INSERT INTO otp_codes(mobile, code_hash, expires_at, created_at) VALUES (?,?,?,?)')
        ->execute([$mobile, hash_hmac('sha256', $code, $mobile), time() + 600, time()]);
    send_sms($mobile, "Your " . cfg('school.name') . " login code is $code. It is valid for 10 minutes.");
    return cfg('portal.demo_mode') ? ['ok' => true, 'demo_code' => $code] : ['ok' => true];
}

function otp_verify(string $mobile, string $code): bool {
    $row = one('SELECT * FROM otp_codes WHERE mobile = ? ORDER BY id DESC LIMIT 1', [$mobile]);
    if (!$row || $row['expires_at'] < time() || $row['attempts'] >= 5) return false;
    db()->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
    if (!hash_equals($row['code_hash'], hash_hmac('sha256', $code, $mobile))) return false;
    db()->prepare('DELETE FROM otp_codes WHERE mobile = ?')->execute([$mobile]);
    return true;
}

function guardian_login(string $mobile, ?string $name = null): array {
    $g = one('SELECT * FROM guardians WHERE mobile = ?', [$mobile]);
    if (!$g) {
        db()->prepare('INSERT INTO guardians(name, mobile, created_at) VALUES (?,?,?)')->execute([$name ?: 'Parent', $mobile, now_utc()]);
        $g = one('SELECT * FROM guardians WHERE mobile = ?', [$mobile]);
        audit('system', 'guardian_created', 'guardian', $g['id']);
    }
    start_session(); session_regenerate_id(true); $_SESSION['guardian_id'] = (int)$g['id'];
    return $g;
}

function current_guardian(): ?array {
    start_session();
    return empty($_SESSION['guardian_id']) ? null : one('SELECT * FROM guardians WHERE id = ?', [$_SESSION['guardian_id']]);
}

function require_guardian(): array {
    $g = current_guardian();
    if (!$g) { header('Location: login.php?next=' . rawurlencode(basename($_SERVER['SCRIPT_NAME']) . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''))); exit; }
    return $g;
}

require_once __DIR__ . '/staff.php';
require_once __DIR__ . '/attendance.php';

/* ---------- applications ---------- */

function new_application(int $guardianId, ?string $year = null): int {
    return (int)tx(function () use ($guardianId, $year) {
        $year = $year ?: (string)cfg('portal.admission_year');
        $no = sprintf('APP-%d-%04d', year_start($year), next_number('app-' . year_start($year)));
        $now = now_utc();
        db()->prepare('INSERT INTO applications(app_no, guardian_id, academic_year, created_at, updated_at) VALUES (?,?,?,?,?)')
            ->execute([$no, $guardianId, $year, $now, $now]);
        $id = (int)db()->lastInsertId();
        audit('guardian:' . $guardianId, 'application_started', 'application', $id, $no);
        return $id;
    });
}

function app_for_guardian(int $appId, int $guardianId): ?array {
    return one('SELECT * FROM applications WHERE id = ? AND guardian_id = ?', [$appId, $guardianId]);
}

/** Fields still needed before an application can be submitted. */
function app_missing(array $a): array {
    $m = [];
    foreach (['child_name' => "child's name", 'dob' => 'date of birth', 'gender' => 'gender', 'class_applying' => 'class applying for',
              'father_name' => "father's name", 'mother_name' => "mother's name", 'address' => 'home address'] as $k => $label) {
        if (trim((string)($a[$k] ?? '')) === '') $m[] = $label;
    }
    $has = one("SELECT COUNT(*) c FROM documents WHERE application_id = ? AND kind = 'birth_certificate'", [$a['id']]);
    if (!(int)$has['c']) $m[] = 'birth certificate upload';
    return $m;
}

function set_app_status(int $appId, string $status, string $actor, string $note = ''): void {
    $old = one('SELECT status FROM applications WHERE id = ?', [$appId]);
    db()->prepare('UPDATE applications SET status = ?, decision_note = COALESCE(NULLIF(?, ""), decision_note), updated_at = ? WHERE id = ?')
        ->execute([$status, $note, now_utc(), $appId]);
    audit($actor, 'application_status', 'application', $appId, ($old['status'] ?? '?') . ' -> ' . $status . ($note ? " ($note)" : ''));
}

/* ---------- fees and invoices ---------- */

function create_invoice(array $f): int {
    $year = $f['academic_year'];
    $no = sprintf('INV-%d-%06d', year_start($year), next_number('inv-' . year_start($year)));
    db()->prepare('INSERT INTO invoices(invoice_no, guardian_id, student_id, application_id, academic_year, head, kind, amount_paise, due_date, created_at)
                   VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([$no, $f['guardian_id'], $f['student_id'] ?? null, $f['application_id'] ?? null, $year, $f['head'], $f['kind'],
                   $f['amount_paise'], $f['due_date'], now_utc()]);
    return (int)db()->lastInsertId();
}

/** Office makes an offer: sets status and raises the admission-fee invoice from the fee structure. */
function offer_admission(int $appId, string $actor, ?string $dueDate = null): int {
    return (int)tx(function () use ($appId, $actor, $dueDate) {
        $a = one('SELECT * FROM applications WHERE id = ?', [$appId]);
        if (!$a || !in_array($a['status'], ['submitted', 'under_review'], true)) throw new RuntimeException('Only submitted applications can receive an offer.');
        $fee = one("SELECT * FROM fee_structures WHERE academic_year = ? AND class_name = ? AND kind = 'admission'", [$a['academic_year'], $a['class_applying']]);
        if (!$fee) throw new RuntimeException('No admission fee is set for ' . $a['class_applying'] . ' in ' . $a['academic_year'] . '. Add it under fee structures first.');
        $existing = one('SELECT id FROM invoices WHERE application_id = ? AND head = ?', [$appId, $fee['head']]);
        $inv = $existing ? (int)$existing['id'] : create_invoice([
            'guardian_id' => $a['guardian_id'], 'application_id' => $appId, 'academic_year' => $a['academic_year'],
            'head' => $fee['head'], 'kind' => 'admission', 'amount_paise' => $fee['amount_paise'],
            'due_date' => $dueDate ?: date('Y-m-d', strtotime('+7 days')),
        ]);
        set_app_status($appId, 'offered', $actor);
        return $inv;
    });
}

/**
 * Turns an accepted applicant into a student: enrollment number, section, roll number, term invoices.
 * Safe to call twice (returns the existing student).
 */
function enroll_student(int $appId, string $actor = 'system'): int {
    return (int)tx(function () use ($appId, $actor) {
        $exists = one('SELECT id FROM students WHERE application_id = ?', [$appId]);
        if ($exists) return (int)$exists['id'];
        $a = one('SELECT * FROM applications WHERE id = ?', [$appId]);
        if (!$a || !in_array($a['status'], ['offered', 'accepted'], true)) throw new RuntimeException('Application is not ready for enrollment.');

        $year = $a['academic_year']; $class = $a['class_applying'];
        $today = $GLOBALS['__as_of'] ?? date('Y-m-d'); // only the seeder overrides this
        $enr = sprintf('%s%02d-%04d', cfg('portal.school_code'), year_start($year) % 100, next_number('enroll-' . year_start($year)));

        $section = null; $roll = 1;
        foreach ((array)cfg('portal.sections') as $s) {
            $c = one('SELECT COUNT(*) c, COALESCE(MAX(roll_no),0) m FROM class_enrollments WHERE academic_year = ? AND class_name = ? AND section = ?', [$year, $class, $s]);
            if ((int)$c['c'] < (int)cfg('portal.section_capacity')) { $section = $s; $roll = (int)$c['m'] + 1; break; }
        }
        if ($section === null) throw new RuntimeException("$class is full in every section. Add a section in the settings.");

        db()->prepare('INSERT INTO students(enrollment_no, application_id, guardian_id, name, dob, gender, admitted_on) VALUES (?,?,?,?,?,?,?)')
            ->execute([$enr, $appId, $a['guardian_id'], $a['child_name'], $a['dob'], $a['gender'], $today]);
        $sid = (int)db()->lastInsertId();
        db()->prepare('INSERT INTO class_enrollments(student_id, academic_year, class_name, section, roll_no) VALUES (?,?,?,?,?)')
            ->execute([$sid, $year, $class, $section, $roll]);
        db()->prepare('UPDATE invoices SET student_id = ? WHERE application_id = ?')->execute([$sid, $appId]);

        foreach (all("SELECT * FROM fee_structures WHERE academic_year = ? AND class_name = ? AND kind = 'term' ORDER BY due_date", [$year, $class]) as $f) {
            if ($f['due_date'] < $today) continue; // terms already past when the child joins are not billed automatically
            create_invoice(['guardian_id' => $a['guardian_id'], 'student_id' => $sid, 'academic_year' => $year,
                            'head' => $f['head'], 'kind' => 'term', 'amount_paise' => $f['amount_paise'], 'due_date' => $f['due_date']]);
        }
        set_app_status($appId, 'accepted', $actor);
        audit($actor, 'student_enrolled', 'student', $sid, "$enr, $class-$section, roll $roll");
        return $sid;
    });
}

/* ---------- payments ---------- */

/** A receipt always carries its invoice's serial, so INV-2026-000012 is paid by RCP-2026-000012 everywhere. */
function receipt_no_for(string $invoiceNo): string { return preg_replace('/^INV-/', 'RCP-', $invoiceNo); }

const OFFICE_PAY_METHODS = [
    'upi' => 'UPI', 'razorpay' => 'Razorpay (online)', 'bank transfer' => 'Bank transfer (NEFT, IMPS, RTGS)',
    'card' => 'Card or POS machine', 'cheque' => 'Cheque', 'cash' => 'Cash', 'other' => 'Other',
];

/** Creates a payment attempt for one invoice and its gateway order. */
function begin_payment(int $invoiceId, int $guardianId): array {
    $inv = one('SELECT * FROM invoices WHERE id = ? AND guardian_id = ?', [$invoiceId, $guardianId]);
    if (!$inv) throw new RuntimeException('That fee was not found on your account.');
    if ($inv['status'] !== 'unpaid') throw new RuntimeException('This fee is already paid.');
    $gw = gateway();
    $order = $gw->createOrder((int)$inv['amount_paise'], $inv['invoice_no'], ['invoice_id' => (string)$inv['id'], 'invoice_no' => $inv['invoice_no']]);
    db()->prepare('INSERT INTO payments(invoice_id, gateway, order_id, amount_paise, raw, created_at) VALUES (?,?,?,?,?,?)')
        ->execute([$invoiceId, $gw->name(), $order['order_id'], $inv['amount_paise'], json_encode($order['raw']), now_utc()]);
    return one('SELECT * FROM payments WHERE id = ?', [db()->lastInsertId()]);
}

/**
 * Marks a payment as paid. Called from both the browser return and the webhook, so it must be idempotent.
 * @return array{ok:bool, already?:bool, error?:string, payment_id?:int, receipt_no?:string}
 */
function complete_payment(string $orderId, string $gatewayPaymentId, ?int $reportedAmount = null, array $raw = [], string $method = ''): array {
    return tx(function () use ($orderId, $gatewayPaymentId, $reportedAmount, $raw, $method) {
        $p = one('SELECT * FROM payments WHERE order_id = ?', [$orderId]);
        if (!$p) return ['ok' => false, 'error' => 'Unknown order.'];
        if ($p['status'] === 'paid' || $p['status'] === 'duplicate') {
            $r = one('SELECT receipt_no FROM receipts WHERE payment_id = ?', [$p['id']]);
            return ['ok' => true, 'already' => true, 'payment_id' => (int)$p['id'], 'receipt_no' => $r['receipt_no'] ?? ''];
        }
        if ($reportedAmount !== null && $reportedAmount !== (int)$p['amount_paise']) {
            db()->prepare("UPDATE payments SET status = 'failed', raw = ? WHERE id = ?")->execute([json_encode(['error' => 'amount_mismatch', 'reported' => $reportedAmount] + $raw), $p['id']]);
            audit('gateway', 'payment_amount_mismatch', 'payment', $p['id'], "expected {$p['amount_paise']}, got $reportedAmount");
            return ['ok' => false, 'error' => 'Amount mismatch. The office has been alerted.'];
        }
        $inv = one('SELECT * FROM invoices WHERE id = ?', [$p['invoice_id']]);
        $now = now_utc();
        if ($inv['status'] === 'paid') {
            db()->prepare("UPDATE payments SET status = 'duplicate', gateway_payment_id = ?, paid_at = ?, raw = ? WHERE id = ?")
                ->execute([$gatewayPaymentId, $now, json_encode($raw), $p['id']]);
            audit('gateway', 'duplicate_payment', 'payment', $p['id'], 'invoice already paid; refund needed');
            return ['ok' => true, 'already' => true, 'payment_id' => (int)$p['id'], 'receipt_no' => ''];
        }
        db()->prepare("UPDATE payments SET status = 'paid', gateway_payment_id = ?, method = ?, paid_at = ?, raw = ? WHERE id = ?")
            ->execute([$gatewayPaymentId, $method ?: null, $now, json_encode($raw ?: json_decode((string)$p['raw'], true)), $p['id']]);
        db()->prepare("UPDATE invoices SET status = 'paid', paid_at = ? WHERE id = ?")->execute([$now, $inv['id']]);
        $rno = receipt_no_for($inv['invoice_no']);
        db()->prepare('INSERT INTO receipts(receipt_no, payment_id, issued_at) VALUES (?,?,?)')->execute([$rno, $p['id'], $now]);
        audit('gateway:' . $p['gateway'], 'payment_paid', 'payment', $p['id'], "{$inv['invoice_no']} $rno " . inr((int)$p['amount_paise']));
        if ($inv['kind'] === 'admission' && $inv['application_id']) enroll_student((int)$inv['application_id'], 'system');
        return ['ok' => true, 'payment_id' => (int)$p['id'], 'receipt_no' => $rno];
    });
}

/**
 * Records a payment that did not go through the website: UPI/Razorpay/bank money the office has checked, or cash and cheque.
 * $d: method, ref (transaction id, UTR or cheque number), payer (name on the payment), amount_paise, note.
 * The staff member must have checked the payer name and transaction number against Razorpay or the bank statement.
 */
function record_offline_payment(int $invoiceId, array $d, string $actor): array {
    $inv = one('SELECT * FROM invoices WHERE id = ?', [$invoiceId]);
    if (!$inv || $inv['status'] !== 'unpaid') return ['ok' => false, 'error' => 'This invoice is not open for payment.'];
    $method = (string)($d['method'] ?? '');
    if (!isset(OFFICE_PAY_METHODS[$method])) return ['ok' => false, 'error' => 'Choose how the money was received.'];
    $ref = trim((string)($d['ref'] ?? '')); $payer = trim((string)($d['payer'] ?? ''));
    if (mb_strlen($payer) < 2) return ['ok' => false, 'error' => 'Enter the name that appears on the payment.'];
    if ($method !== 'cash' && !preg_match('/^[A-Za-z0-9\-_\/]{6,40}$/', $ref)) return ['ok' => false, 'error' => 'Enter the transaction number exactly as shown in Razorpay or the bank (6 to 40 letters and digits).'];
    if ($method === 'cash') $ref = $ref !== '' ? $ref : 'CASH-' . $inv['invoice_no'];
    if ((int)($d['amount_paise'] ?? -1) !== (int)$inv['amount_paise']) return ['ok' => false, 'error' => 'The amount received must equal the invoice amount of ' . inr((int)$inv['amount_paise']) . '. Part payments are not supported.'];
    $used = one('SELECT i.invoice_no FROM payments p JOIN invoices i ON i.id = p.invoice_id WHERE p.gateway_payment_id = ? COLLATE NOCASE', [$ref]);
    if ($used) return ['ok' => false, 'error' => "Transaction number $ref is already recorded against invoice {$used['invoice_no']}."];
    $order = 'offline_' . bin2hex(random_bytes(6));
    db()->prepare('INSERT INTO payments(invoice_id, gateway, order_id, amount_paise, payer_name, recorded_by, note, created_at) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$invoiceId, 'office', $order, $inv['amount_paise'], $payer, $actor, mb_substr(trim((string)($d['note'] ?? '')), 0, 200) ?: null, now_utc()]);
    $r = complete_payment($order, $ref, null, ['recorded_by' => $actor, 'payer' => $payer, 'checked' => true], $method);
    if (!empty($r['ok'])) audit($actor, 'payment_recorded', 'payment', $r['payment_id'] ?? 0, "{$inv['invoice_no']} {$r['receipt_no']} $method ref $ref payer $payer " . inr((int)$inv['amount_paise']));
    return $r;
}

/** Reads the office payment form the same way on every page. */
function office_payment_input(): array {
    $amt = (string)($_POST['amount'] ?? '');
    return ['method' => (string)($_POST['method'] ?? ''), 'ref' => (string)($_POST['ref'] ?? ''), 'payer' => (string)($_POST['payer'] ?? ''),
            'amount_paise' => preg_match('/^\d+(\.\d{1,2})?$/', $amt) ? (int)round((float)$amt * 100) : -1, 'note' => (string)($_POST['note'] ?? ''),
            'checked' => !empty($_POST['checked'])];
}

function fail_payment(string $orderId, string $reason): void {
    db()->prepare("UPDATE payments SET status = 'failed', raw = ? WHERE order_id = ? AND status = 'created'")
        ->execute([json_encode(['error' => $reason]), $orderId]);
}

/* ---------- reporting ---------- */

function student_card(int $studentId, ?string $year = null): ?array {
    if (!$year) { // the class of the current session, else the newest one (a child admitted for next session)
        $cur = (string)cfg('portal.academic_year');
        $year = (string)(one('SELECT academic_year FROM class_enrollments WHERE student_id = ? ORDER BY (academic_year = ?) DESC, academic_year DESC LIMIT 1', [$studentId, $cur])['academic_year'] ?? $cur);
    }
    return one('SELECT s.*, ce.class_name, ce.section, ce.roll_no, ce.academic_year FROM students s
                LEFT JOIN class_enrollments ce ON ce.student_id = s.id AND ce.academic_year = ? WHERE s.id = ?', [$year, $studentId]);
}

function invoice_state(array $i): string {
    if ($i['status'] === 'paid') return 'paid';
    return $i['due_date'] < date('Y-m-d') ? 'overdue' : 'due';
}

/** Things an accountant should look at. Each item: [severity, text]. */
function reconcile(): array {
    $out = [];
    $q = fn(string $sql) => all($sql);
    foreach ($q("SELECT i.invoice_no FROM invoices i WHERE i.status='paid' AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.invoice_id=i.id AND p.status='paid')") as $r)
        $out[] = ['bad', "Invoice {$r['invoice_no']} is marked paid but has no paid payment."];
    foreach ($q("SELECT i.invoice_no, r.receipt_no FROM receipts r JOIN payments p ON p.id=r.payment_id JOIN invoices i ON i.id=p.invoice_id WHERE r.receipt_no != 'RCP-' || substr(i.invoice_no, 5)") as $r)
        $out[] = ['bad', "Receipt {$r['receipt_no']} does not match its invoice {$r['invoice_no']}."];
    foreach ($q("SELECT p.order_id FROM payments p WHERE p.status='paid' AND NOT EXISTS (SELECT 1 FROM receipts r WHERE r.payment_id=p.id)") as $r)
        $out[] = ['bad', "Payment {$r['order_id']} is paid but has no receipt."];
    foreach ($q("SELECT p.order_id, i.invoice_no FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE p.status='paid' AND i.status!='paid'") as $r)
        $out[] = ['bad', "Payment {$r['order_id']} is paid but invoice {$r['invoice_no']} is still open."];
    foreach ($q("SELECT p.order_id, i.invoice_no, p.amount_paise FROM payments p JOIN invoices i ON i.id=p.invoice_id WHERE p.status='duplicate'") as $r)
        $out[] = ['bad', "Duplicate payment {$r['order_id']} on {$r['invoice_no']} (" . inr((int)$r['amount_paise']) . "). Refund it in the gateway dashboard."];
    foreach ($q("SELECT p.order_id FROM payments p WHERE p.status='failed' AND p.raw LIKE '%amount_mismatch%'") as $r)
        $out[] = ['bad', "Order {$r['order_id']} reported a different amount from the invoice."];
    foreach ($q("SELECT s.enrollment_no FROM students s WHERE NOT EXISTS (SELECT 1 FROM class_enrollments ce WHERE ce.student_id=s.id)") as $r)
        $out[] = ['bad', "Student {$r['enrollment_no']} has no class or roll number."];
    foreach ($q("SELECT a.app_no FROM applications a WHERE a.status='accepted' AND NOT EXISTS (SELECT 1 FROM students s WHERE s.application_id=a.id)") as $r)
        $out[] = ['bad', "Application {$r['app_no']} is accepted but has no student record."];
    $ab = one("SELECT COUNT(*) c FROM payments WHERE status='created' AND created_at < ?", [gmdate('Y-m-d H:i:s', time() - 3600)]);
    if ((int)$ab['c']) $out[] = ['info', "{$ab['c']} payment attempt(s) were started more than an hour ago and never finished. This is normal if parents closed the page."];
    return $out;
}

/* ---------- documents ---------- */

const DOC_KINDS = ['birth_certificate' => 'Birth certificate', 'transfer_certificate' => 'Transfer certificate', 'other' => 'Other document'];

function docs_dir(): string { $d = __DIR__ . '/../data/docs'; if (!is_dir($d)) mkdir($d, 0750, true); return $d; }

/** @return array{ok:bool,error?:string} */
function save_upload(int $appId, string $kind, array $file): array {
    if (!isset(DOC_KINDS[$kind])) return ['ok' => false, 'error' => 'Choose which document this is.'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return ['ok' => false, 'error' => 'Choose a file to upload.'];
    if ($file['error'] !== UPLOAD_ERR_OK) return ['ok' => false, 'error' => 'The upload did not finish. Please try again.'];
    $max = (int)cfg('portal.doc_max_mb') * 1024 * 1024;
    if ($file['size'] > $max) return ['ok' => false, 'error' => 'That file is larger than ' . cfg('portal.doc_max_mb') . ' MB. Take a smaller photo or scan.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if (!$ext) return ['ok' => false, 'error' => 'Upload a PDF, JPG or PNG file.'];
    if ((int)one('SELECT COUNT(*) c FROM documents WHERE application_id = ?', [$appId])['c'] >= 6) return ['ok' => false, 'error' => 'You can upload up to 6 documents.'];
    $stored = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], docs_dir() . '/' . $stored)) return ['ok' => false, 'error' => 'We could not save the file. Please try again.'];
    $orig = preg_replace('/[^\w.\- ]+/u', '', basename((string)$file['name'])) ?: ('document.' . $ext);
    db()->prepare('INSERT INTO documents(application_id, kind, original_name, stored_name, mime, size, uploaded_at) VALUES (?,?,?,?,?,?,?)')
        ->execute([$appId, $kind, mb_substr($orig, 0, 80), $stored, $mime, $file['size'], now_utc()]);
    return ['ok' => true];
}

function stream_document(array $doc): never {
    $path = docs_dir() . '/' . $doc['stored_name'];
    if (!is_file($path)) { http_response_code(404); exit('File not found.'); }
    header('Content-Type: ' . $doc['mime']);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . rawurlencode($doc['original_name']) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path); exit;
}
require_once __DIR__ . '/holidays.php';
require_once __DIR__ . '/messaging.php';
