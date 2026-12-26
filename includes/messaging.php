<?php
declare(strict_types=1);
/** Messages from the school to parents: whole school, a class, a section or one student. */

const MSG_CHANNELS = ['portal' => 'Parent portal (always included)', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'sms' => 'SMS'];

/** Classes and sections a teacher may message: the ones they are assigned to or teach in the timetable. */
function msg_teacher_scope(int $staffId): array {
    $year = (string)cfg('portal.academic_year'); $set = [];
    foreach (all("SELECT class_name, section FROM teacher_assignments WHERE staff_id = ? AND status = 'active' AND ends_on >= ?", [$staffId, date('Y-m-d')]) as $r) $set[$r['class_name'] . '|' . $r['section']] = [$r['class_name'], $r['section']];
    foreach (all('SELECT DISTINCT class_name, section FROM timetable_slots WHERE academic_year = ? AND staff_id = ?', [$year, $staffId]) as $r) $set[$r['class_name'] . '|' . $r['section']] = [$r['class_name'], $r['section']];
    return array_values($set);
}
function msg_is_teacher(): bool { $u = staff_user(); return $u && $u['role'] === 'teacher'; }

/**
 * Parents who should get a message. One entry per parent, even with several children.
 * @return array<int,array{id:int,name:string,mobile:string,email:?string,students:string,classes:string,due:int}>
 */
function msg_recipients(string $audience, string $class, string $section, int $studentId, bool $onlyDue, ?array $limitTo = null): array {
    $year = (string)cfg('portal.academic_year'); $where = ["s.status = 'active'"]; $args = [$year];
    if ($audience === 'class') { $where[] = 'ce.class_name = ?'; $args[] = $class; }
    elseif ($audience === 'section') { $where[] = 'ce.class_name = ?'; $where[] = 'ce.section = ?'; array_push($args, $class, $section); }
    elseif ($audience === 'student') { $where[] = 's.id = ?'; $args[] = $studentId; }
    $rows = all("SELECT g.id gid, g.name gname, g.mobile, g.email, s.id sid, s.name sname, ce.class_name, ce.section FROM students s
                 JOIN class_enrollments ce ON ce.student_id = s.id AND ce.academic_year = ? JOIN guardians g ON g.id = s.guardian_id
                 WHERE " . implode(' AND ', $where) . ' ORDER BY g.name, s.name', $args);
    $out = [];
    foreach ($rows as $r) {
        if ($limitTo !== null && !in_array([$r['class_name'], $r['section']], $limitTo, true)) continue;
        $gid = (int)$r['gid'];
        $out[$gid] ??= ['id' => $gid, 'name' => $r['gname'], 'mobile' => $r['mobile'], 'email' => $r['email'], 'kids' => [], 'cls' => []];
        $out[$gid]['kids'][] = $r['sname']; $out[$gid]['cls'][] = $r['class_name'] . '-' . $r['section'];
    }
    $res = [];
    foreach ($out as $gid => $o) {
        $due = (int)one("SELECT COALESCE(SUM(amount_paise),0) t FROM invoices WHERE guardian_id = ? AND status = 'unpaid' AND due_date <= ?", [$gid, date('Y-m-d')])['t'];
        if ($onlyDue && $due <= 0) continue;
        $res[] = ['id' => $gid, 'name' => $o['name'], 'mobile' => $o['mobile'], 'email' => $o['email'], 'students' => implode(' and ', array_unique($o['kids'])), 'classes' => implode(', ', array_unique($o['cls'])), 'due' => $due];
    }
    return $res;
}

/** Fills {parent}, {student}, {class} and {due} for one parent. */
function msg_render(string $text, array $r): string {
    return strtr($text, ['{parent}' => $r['name'], '{student}' => $r['students'], '{class}' => $r['classes'], '{due}' => $r['due'] > 0 ? inr($r['due']) : 'nothing']);
}

/** Sends one message through one channel. In demo mode nothing leaves the server: it is recorded and marked "simulated". */
function msg_deliver(string $channel, array $r, string $subject, string $text): array {
    $demo = (bool)cfg('portal.demo_mode');
    if ($channel === 'portal') return ['delivered', 'Shown in the parent account'];
    if ($channel === 'email') {
        if (!$r['email'] || !filter_var($r['email'], FILTER_VALIDATE_EMAIL)) return ['skipped', 'No email address on file'];
        if ($demo) return ['simulated', 'Demo: recorded, no email was sent'];
        $ok = @mail($r['email'], $subject, $text, 'From: ' . cfg('school.email') . "\r\nContent-Type: text/plain; charset=UTF-8");
        return $ok ? ['delivered', 'Handed to the mail server'] : ['failed', 'The mail server refused it'];
    }
    if ($channel === 'sms') {
        if ($demo) { send_sms($r['mobile'], $text); return ['simulated', 'Demo: written to the SMS log, not sent']; }
        send_sms($r['mobile'], $text); return ['delivered', 'Handed to the SMS service'];
    }
    if ($channel === 'whatsapp') {
        if ($demo) return ['simulated', 'Demo: recorded, not sent. Use the WhatsApp link to send by hand'];
        return ['failed', 'WhatsApp Business API is not connected yet. Use the WhatsApp link to send by hand'];
    }
    return ['failed', 'Unknown channel'];
}
function wa_link(string $mobile, string $text): string { return 'https://wa.me/91' . preg_replace('/\D/', '', $mobile) . '?text=' . rawurlencode($text); }

/** Creates the message and delivers it to each parent. @return array{id:int,counts:array} */
function msgx_send(int $senderId, array $d, array $recipients): array {
    $channels = array_values(array_unique(array_merge(['portal'], array_intersect((array)$d['channels'], ['whatsapp', 'email', 'sms']))));
    $mid = (int)tx(function () use ($senderId, $d, $recipients, $channels) {
        db()->prepare('INSERT INTO messages(sender_id, audience, class_name, section, student_id, only_due, channels, subject, body, parent_count, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$senderId, $d['audience'], $d['class'] ?: null, $d['section'] ?: null, $d['student_id'] ?: null, $d['only_due'] ? 1 : 0, implode(',', $channels), $d['subject'], $d['body'], count($recipients), now_utc()]);
        return (int)db()->lastInsertId();
    });
    $counts = [];
    $ins = db()->prepare('INSERT INTO message_deliveries(message_id, guardian_id, channel, address, status, detail, rendered, created_at) VALUES (?,?,?,?,?,?,?,?)');
    foreach ($recipients as $r) {
        $text = msg_render($d['body'], $r); $subject = msg_render($d['subject'], $r);
        foreach ($channels as $ch) {
            [$st, $detail] = msg_deliver($ch, $r, $subject, $text);
            $ins->execute([$mid, $r['id'], $ch, $ch === 'email' ? $r['email'] : $r['mobile'], $st, $detail, $text, now_utc()]);
            $counts[$ch][$st] = ($counts[$ch][$st] ?? 0) + 1;
        }
    }
    return ['id' => $mid, 'counts' => $counts];
}

function guardian_inbox(int $guardianId, int $limit = 5): array {
    return all("SELECT m.subject, md.rendered, m.created_at FROM message_deliveries md JOIN messages m ON m.id = md.message_id WHERE md.guardian_id = ? AND md.channel = 'portal' ORDER BY m.id DESC LIMIT " . (int)$limit, [$guardianId]);
}
