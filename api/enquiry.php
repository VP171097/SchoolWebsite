<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(int $code, array $body): never { http_response_code($code); echo json_encode($body); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false, 'error' => 'Use the enquiry form to send this request.']);
if (!csrf_ok($_POST['csrf'] ?? null)) out(400, ['ok' => false, 'error' => 'This page expired. Refresh it and send the form again.']);

// Honeypot and a minimum fill time (bots submit instantly).
if (!empty($_POST['website'])) out(200, ['ok' => true]);
$rendered = (int)($_POST['t'] ?? 0);
if ($rendered && time() - $rendered < 3) out(429, ['ok' => false, 'error' => 'That was very quick. Please check your details and send again.']);

$clean = fn(string $k, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST[$k] ?? ''))), 0, $max);
$parent = $clean('parent_name', 80);
$phone  = preg_replace('/\D+/', '', (string)($_POST['phone'] ?? ''));
$phone  = preg_replace('/^(91|0)(?=\d{10}$)/', '', $phone);
$email  = $clean('email', 120);
$child  = $clean('child_name', 80);
$class  = $clean('class_applying', 20);
$visit  = $clean('visit_date', 10);
$msg    = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 800);
$source = $clean('source', 40);

$errors = [];
if (mb_strlen($parent) < 2) $errors['parent_name'] = 'Enter the parent or guardian name.';
if (!preg_match('/^[6-9]\d{9}$/', (string)$phone)) $errors['phone'] = 'Enter a 10-digit mobile number.';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'This email address looks incomplete.';
if (!in_array($class, class_options(), true)) $errors['class_applying'] = 'Choose the class you are applying for.';
if ($visit !== '') {
    $d = DateTime::createFromFormat('Y-m-d', $visit);
    if (!$d || $d->format('Y-m-d') !== $visit || $d < new DateTime('today')) $errors['visit_date'] = 'Pick a date from today onwards.';
}
if ($errors) out(422, ['ok' => false, 'errors' => $errors, 'error' => 'Please fix the highlighted fields.']);

$pdo  = db();
$iph  = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|vps');
$cnt  = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE ip_hash = ? AND created_at > datetime('now','-1 hour')");
$cnt->execute([$iph]);
if ((int)$cnt->fetchColumn() >= 5) out(429, ['ok' => false, 'error' => 'Too many enquiries from this connection. Please call the school office instead.']);

$st = $pdo->prepare('INSERT INTO enquiries (parent_name,phone,email,child_name,class_applying,visit_date,message,source,ip_hash)
                     VALUES (?,?,?,?,?,?,?,?,?)');
$st->execute([$parent, $phone, $email ?: null, $child ?: null, $class, $visit ?: null, $msg ?: null, $source ?: null, $iph]);

if ($to = cfg('notify_email')) {
    $body = "New admission enquiry\n\nParent: $parent\nPhone: $phone\nEmail: $email\nChild: $child\nClass: $class\nVisit date: $visit\n\n$msg\n";
    @mail($to, 'New admission enquiry: ' . $parent, $body, 'Content-Type: text/plain; charset=UTF-8');
}

out(200, ['ok' => true, 'message' => 'Thank you, ' . explode(' ', $parent)[0] . '. The admissions team will call you on ' . $phone . ' within one working day.']);
