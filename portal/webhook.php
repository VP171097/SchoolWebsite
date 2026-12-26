<?php
declare(strict_types=1);
/**
 * Gateway webhook (Razorpay "payment.captured"). Confirms payments even if the parent closed the browser.
 * Point the gateway dashboard at https://YOUR-DOMAIN/portal/webhook.php
 */
require __DIR__ . '/../includes/portal.php';
header('Content-Type: application/json');
$body = (string)file_get_contents('php://input');
$sig = (string)($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
try { $gw = gateway(); } catch (Throwable $e) { http_response_code(503); exit(json_encode(['ok' => false])); }
if (!$gw->verifyWebhook($body, $sig)) { http_response_code(400); exit(json_encode(['ok' => false, 'error' => 'bad signature'])); }

$ev = json_decode($body, true) ?: [];
if (($ev['event'] ?? '') === 'payment.captured') {
    $e = $ev['payload']['payment']['entity'] ?? [];
    if (!empty($e['order_id']) && !empty($e['id'])) {
        $r = complete_payment((string)$e['order_id'], (string)$e['id'], isset($e['amount']) ? (int)$e['amount'] : null, ['via' => 'webhook', 'event' => $ev['event']], (string)($e['method'] ?? ''));
        echo json_encode(['ok' => $r['ok']]); exit;
    }
} elseif (($ev['event'] ?? '') === 'payment.failed') {
    $e = $ev['payload']['payment']['entity'] ?? [];
    if (!empty($e['order_id'])) fail_payment((string)$e['order_id'], (string)($e['error_description'] ?? 'failed'));
}
echo json_encode(['ok' => true]);
