<?php
declare(strict_types=1);
require __DIR__ . '/../includes/admin-ui.php';
admin_guard('messages.send');
$me = staff_user(); $id = (int)($_GET['id'] ?? 0);
$m = one('SELECT m.*, u.name sender FROM messages m JOIN staff_users u ON u.id = m.sender_id WHERE m.id = ?', [$id]);
if (!$m || ($m['sender_id'] != $me['id'] && $me['role'] !== 'admin')) { http_response_code(404); exit('Message not found.'); }
$rows = all("SELECT md.*, g.name gname, g.mobile FROM message_deliveries md JOIN guardians g ON g.id = md.guardian_id WHERE md.message_id = ? ORDER BY g.name, md.channel", [$id]);
$by = []; foreach ($rows as $r) $by[$r['guardian_id']][] = $r;
$badge = ['delivered' => 'b-green', 'simulated' => 'b-blue', 'skipped' => 'b-grey', 'failed' => 'b-red'];
admin_open('Message details', 'messages', 'messages.send'); admin_flash();
?>
<div class="row" style="margin-bottom:12px"><a class="btn alt" href="messages.php">&larr; Messages</a></div>
<div class="card"><h2 style="margin-top:0"><?= e($m['subject']) ?></h2>
  <p class="mute">Sent <?= e(ist($m['created_at'], 'd M Y, g:i a')) ?> by <?= e($m['sender']) ?> to <?= (int)$m['parent_count'] ?> parent(s). Through: <?= e($m['channels']) ?>.</p>
  <div style="white-space:pre-line;background:#f4f7ff;border-radius:10px;padding:12px"><?= e($m['body']) ?></div></div>
<?php if (cfg('portal.demo_mode')): ?><p class="alert info">Demo: "Simulated" means the message was recorded but WhatsApp, email and SMS were not really sent. Use the WhatsApp link on each row to send by hand.</p><?php endif; ?>
<div class="wrap"><table><thead><tr><th>Parent</th><th>Mobile</th><th>Result by channel</th><th></th></tr></thead><tbody>
<?php foreach ($by as $gid => $list): $first = $list[0]; ?><tr><td><?= e($first['gname']) ?></td><td><?= e($first['mobile']) ?></td>
  <td><?php foreach ($list as $r): ?><div><span class="badge <?= $badge[$r['status']] ?? 'b-grey' ?>"><?= e(['whatsapp'=>'WhatsApp','email'=>'Email','sms'=>'SMS','portal'=>'Portal'][$r['channel']] ?? $r['channel']) ?>: <?= e($r['status']) ?></span> <small class="mute"><?= e((string)$r['detail']) ?></small></div><?php endforeach; ?></td>
  <td><a class="btn alt" target="_blank" rel="noopener" href="<?= e(wa_link($first['mobile'], $first['rendered'])) ?>">Open in WhatsApp</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php admin_close();
