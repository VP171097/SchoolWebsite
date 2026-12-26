<?php
declare(strict_types=1);

/**
 * Payment gateway abstraction. "mock" is a demo page that behaves like Razorpay Checkout
 * (same signature scheme). "razorpay" talks to the real API once keys are configured.
 */
interface Gateway {
    public function name(): string;
    /** @return array{order_id:string, raw:array} */
    public function createOrder(int $amountPaise, string $receipt, array $notes): array;
    public function verifyReturn(string $orderId, string $paymentId, string $signature): bool;
    public function verifyWebhook(string $body, string $signature): bool;
}

final class MockGateway implements Gateway {
    public function name(): string { return 'mock'; }
    private function secret(): string { return (string)cfg('gateway.mock_secret'); }
    public function createOrder(int $amountPaise, string $receipt, array $notes): array {
        return ['order_id' => 'order_mock_' . bin2hex(random_bytes(7)), 'raw' => ['amount' => $amountPaise, 'receipt' => $receipt]];
    }
    public function sign(string $orderId, string $paymentId): string { return hash_hmac('sha256', $orderId . '|' . $paymentId, $this->secret()); }
    public function verifyReturn(string $orderId, string $paymentId, string $signature): bool {
        return hash_equals($this->sign($orderId, $paymentId), $signature);
    }
    public function verifyWebhook(string $body, string $signature): bool {
        return hash_equals(hash_hmac('sha256', $body, $this->secret()), $signature);
    }
}

final class RazorpayGateway implements Gateway {
    public function name(): string { return 'razorpay'; }
    private function k(string $key): string { return (string)cfg('gateway.razorpay.' . $key); }
    public function createOrder(int $amountPaise, string $receipt, array $notes): array {
        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_USERPWD => $this->k('key_id') . ':' . $this->k('key_secret'),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['amount' => $amountPaise, 'currency' => 'INR', 'receipt' => $receipt, 'notes' => $notes]),
        ]);
        $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        $data = is_string($res) ? json_decode($res, true) : null;
        if ($code !== 200 || empty($data['id'])) throw new RuntimeException('Could not create the payment order. Please try again.');
        return ['order_id' => $data['id'], 'raw' => $data];
    }
    public function verifyReturn(string $orderId, string $paymentId, string $signature): bool {
        return hash_equals(hash_hmac('sha256', $orderId . '|' . $paymentId, $this->k('key_secret')), $signature);
    }
    public function verifyWebhook(string $body, string $signature): bool {
        $secret = $this->k('webhook_secret');
        return $secret !== '' && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }
    public function keyId(): string { return $this->k('key_id'); }
}

function gateway(): Gateway {
    if (cfg('gateway.driver') === 'razorpay') return new RazorpayGateway();
    if (!cfg('portal.demo_mode')) throw new RuntimeException('Online payment is not switched on yet. Please pay at the school office.');
    return new MockGateway();
}
