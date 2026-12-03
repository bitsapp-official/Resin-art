<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RazorpayService
{
    private const BASE_URL = 'https://api.razorpay.com/v1';

    public function getKeyId(): string
    {
        return trim((string) config('services.razorpay.key', ''));
    }

    public function getKeySecret(): string
    {
        return trim((string) config('services.razorpay.secret', ''));
    }

    public function getWebhookSecret(): string
    {
        return trim((string) config('services.razorpay.webhook_secret', ''));
    }

    public function isConfigured(): bool
    {
        $key = $this->getKeyId();
        $secret = $this->getKeySecret();

        if ($key === '' || $secret === '') {
            return false;
        }

        if (str_contains($key, 'your_key') || str_contains($secret, 'your_razorpay')) {
            return false;
        }

        return true;
    }

    /**
     * Create a Razorpay Order for server-verified checkout pricing.
     */
    public function createOrder(float $amountMajorUnits, string $currency, string $receipt, array $notes = []): array
    {
        $amountSubunits = (int) round($amountMajorUnits * 100);
        if ($amountSubunits < 100) {
            throw new \InvalidArgumentException('Order amount must be at least 1.00 unit in selected currency.');
        }

        $payload = [
            'amount'          => $amountSubunits,
            'currency'        => strtoupper(trim($currency ?: 'INR')),
            'receipt'         => substr($receipt, 0, 40),
            'payment_capture' => 1,
        ];

        if (!empty($notes)) {
            $payload['notes'] = array_map(fn ($v) => (string) $v, $notes);
        }

        $response = $this->client()->post(self::BASE_URL . '/orders', $payload);

        return $this->unwrap($response, 'create Razorpay order');
    }

    /**
     * Retrieve a Razorpay Order by ID.
     */
    public function fetchOrder(string $razorpayOrderId): array
    {
        $response = $this->client()->get(self::BASE_URL . '/orders/' . urlencode($razorpayOrderId));

        return $this->unwrap($response, 'fetch Razorpay order');
    }

    /**
     * Retrieve payments associated with a Razorpay Order ID.
     */
    public function fetchOrderPayments(string $razorpayOrderId): array
    {
        $response = $this->client()->get(self::BASE_URL . '/orders/' . urlencode($razorpayOrderId) . '/payments');

        return $this->unwrap($response, 'fetch Razorpay order payments');
    }

    /**
     * Retrieve a Razorpay Payment by ID.
     */
    public function fetchPayment(string $razorpayPaymentId): array
    {
        $response = $this->client()->get(self::BASE_URL . '/payments/' . urlencode($razorpayPaymentId));

        return $this->unwrap($response, 'fetch Razorpay payment');
    }

    /**
     * Capture an authorized Razorpay payment when not yet auto-captured.
     */
    public function capturePayment(string $razorpayPaymentId, int $amountSubunits, string $currency = 'INR'): array
    {
        $response = $this->client()->post(self::BASE_URL . '/payments/' . urlencode($razorpayPaymentId) . '/capture', [
            'amount'   => $amountSubunits,
            'currency' => strtoupper(trim($currency ?: 'INR')),
        ]);

        return $this->unwrap($response, 'capture Razorpay payment');
    }

    /**
     * Issue a refund for a captured Razorpay payment.
     */
    public function createRefund(string $razorpayPaymentId, int $amountSubunits, array $notes = []): array
    {
        $payload = [
            'amount' => $amountSubunits,
            'speed'  => 'normal',
        ];

        if (!empty($notes)) {
            $payload['notes'] = array_map(fn ($v) => (string) $v, $notes);
        }

        $response = $this->client()->post(self::BASE_URL . '/payments/' . urlencode($razorpayPaymentId) . '/refund', $payload);

        return $this->unwrap($response, 'create Razorpay refund');
    }

    /**
     * Verify Checkout payment callback HMAC-SHA256 signature.
     */
    public function verifyPaymentSignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $secret = $this->getKeySecret();
        if ($secret === '' || $razorpayOrderId === '' || $razorpayPaymentId === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);

        return hash_equals($expected, trim($signature));
    }

    /**
     * Verify Razorpay webhook payload signature (X-Razorpay-Signature header).
     */
    public function verifyWebhookSignature(string $rawPayload, ?string $signature): bool
    {
        $secret = $this->getWebhookSecret();
        if ($secret === '' || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expected, trim($signature));
    }

    /**
     * Strictly verify captured/authorized Razorpay payment currency, order ID, and subunit amount against our order.
     * Prevents underpayment, currency-swap, or cross-order replay attacks.
     */
    public function verifyCapturedAmountAndCurrency(array $paymentPayload, Order $order): ?string
    {
        if (!empty($paymentPayload['order_id']) && !empty($order->payment_reference) && str_starts_with($order->payment_reference, 'order_') && $paymentPayload['order_id'] !== $order->payment_reference) {
            return 'Payment order reference mismatch.';
        }

        $forceInr = (bool) config('services.razorpay.force_inr', false);
        $expectedCurrency = $forceInr ? 'INR' : strtoupper($order->currency ?: 'INR');
        $expectedMajor = (float) ($forceInr ? ($order->inr_grand_total ?: $order->grand_total) : $order->grand_total);
        $expectedSubunits = (int) round($expectedMajor * 100);

        if (isset($paymentPayload['currency'])) {
            $paidCurrency = strtoupper(trim((string) $paymentPayload['currency']));
            if ($paidCurrency !== '' && $paidCurrency !== $expectedCurrency) {
                return "Payment currency mismatch (expected {$expectedCurrency}, received {$paidCurrency}).";
            }
        }

        if (isset($paymentPayload['amount']) && $expectedSubunits > 0) {
            $paidSubunits = (int) $paymentPayload['amount'];
            if ($paidSubunits < $expectedSubunits) {
                return 'Paid amount is lower than the authoritative order total.';
            }
        }

        return null;
    }

    private function client()
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Razorpay API credentials are not configured.');
        }

        return Http::withBasicAuth($this->getKeyId(), $this->getKeySecret())
            ->acceptJson()
            ->timeout(20)
            ->retry(2, 250, fn ($exception, $request) => $exception instanceof \Illuminate\Http\Client\ConnectionException, throw: false);
    }

    private function unwrap(Response $response, string $action): array
    {
        $data = $response->json();

        if ($response->failed() || !is_array($data)) {
            $errorMsg = $data['error']['description'] ?? $data['error']['reason'] ?? $response->body();
            Log::error("Razorpay failed to {$action}", [
                'status' => $response->status(),
                'error'  => is_string($errorMsg) ? $errorMsg : json_encode($errorMsg),
            ]);

            throw new \RuntimeException("Unable to {$action}: " . (is_string($errorMsg) && $errorMsg !== '' ? $errorMsg : 'Gateway error (' . $response->status() . ')'));
        }

        return $data;
    }
}
