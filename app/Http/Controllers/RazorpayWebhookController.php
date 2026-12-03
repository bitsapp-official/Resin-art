<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\RazorpayWebhookEvent;
use App\Models\RefundRequest;
use App\Services\OrderFulfillmentService;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RazorpayWebhookController extends Controller
{
    public function handle(Request $request, RazorpayService $razorpay): JsonResponse
    {
        $rawPayload = $request->getContent();
        $sigHeader = $request->header('X-Razorpay-Signature');
        $webhookSecret = $razorpay->getWebhookSecret();

        if (!empty($webhookSecret) && !str_contains($webhookSecret, 'your_razorpay')) {
            if (!$razorpay->verifyWebhookSignature($rawPayload, $sigHeader)) {
                Log::warning('Razorpay Webhook signature verification failed.');

                return response()->json(['error' => 'Invalid webhook signature'], 400);
            }
        } elseif (app()->isProduction()) {
            Log::error('Razorpay webhook rejected: RAZORPAY_WEBHOOK_SECRET is not configured in production.');

            return response()->json(['error' => 'Webhook secret not configured'], 400);
        }

        $eventData = json_decode($rawPayload, true);
        if (!is_array($eventData) || empty($eventData['event'])) {
            return response()->json(['error' => 'Malformed webhook payload'], 400);
        }

        $eventType = (string) $eventData['event'];
        $paymentEntity = $eventData['payload']['payment']['entity'] ?? [];
        $orderEntity = $eventData['payload']['order']['entity'] ?? [];
        $refundEntity = $eventData['payload']['refund']['entity'] ?? [];

        $eventId = trim((string) $request->header('X-Razorpay-Event-Id', ''));
        if ($eventId === '') {
            $entityId = $refundEntity['id'] ?? $paymentEntity['id'] ?? $orderEntity['id'] ?? sha1($rawPayload);
            $eventId = $eventType . ':' . $entityId;
        }

        Log::info("Razorpay Webhook Received: {$eventType} [Event ID: {$eventId}]");

        if (RazorpayWebhookEvent::hasBeenProcessed($eventId)) {
            Log::info("Razorpay Webhook {$eventId} ({$eventType}) already processed. Skipping.");

            return response()->json([
                'status'   => 'already_processed',
                'event_id' => $eventId,
            ], 200);
        }

        switch ($eventType) {
            case 'payment.captured':
            case 'order.paid':
                $orderReference = $paymentEntity['notes']['order_reference']
                    ?? $orderEntity['notes']['order_reference']
                    ?? $orderEntity['receipt']
                    ?? null;
                $rzpOrderId = $paymentEntity['order_id'] ?? $orderEntity['id'] ?? null;
                $rzpPaymentId = $paymentEntity['id'] ?? null;

                $order = $this->resolveOrder($orderReference, $rzpOrderId);

                if ($order && $rzpPaymentId) {
                    if ($mismatch = $razorpay->verifyCapturedAmountAndCurrency($paymentEntity, $order)) {
                        Log::warning("Razorpay webhook payment rejected for {$order->order_reference}: {$mismatch}", [
                            'event_id' => $eventId,
                            'amount'   => $paymentEntity['amount'] ?? null,
                            'currency' => $paymentEntity['currency'] ?? null,
                        ]);
                        break;
                    }

                    OrderFulfillmentService::fulfill($order, $rzpPaymentId, $paymentEntity);
                    Log::info("Razorpay webhook fulfilled order: {$order->order_reference}");
                } else {
                    Log::warning('Razorpay capture/paid webhook could not match an order.', [
                        'order_reference' => $orderReference,
                        'rzp_order_id'    => $rzpOrderId,
                    ]);
                }
                break;

            case 'payment.failed':
                $orderReference = $paymentEntity['notes']['order_reference'] ?? null;
                $rzpOrderId = $paymentEntity['order_id'] ?? null;
                $order = $this->resolveOrder($orderReference, $rzpOrderId);

                if ($order && $order->payment_status !== 'paid') {
                    $errorMessage = $paymentEntity['error_description']
                        ?? $paymentEntity['error_reason']
                        ?? 'Online payment failed or was declined.';

                    $order->update([
                        'payment_status' => 'failed',
                        'cancel_reason'  => $errorMessage,
                    ]);
                    Log::warning("Razorpay payment failed for order {$order->order_reference}: {$errorMessage}");
                }
                break;

            case 'refund.processed':
            case 'refund.created':
                $rzpPaymentId = $refundEntity['payment_id'] ?? null;
                $rzpRefundId = $refundEntity['id'] ?? null;
                $refundStatus = $refundEntity['status'] ?? 'processed';

                if ($rzpPaymentId) {
                    $payment = Payment::where('payment_reference', $rzpPaymentId)->with('order')->first();
                    if ($payment && $payment->order) {
                        $payment->update(['status' => 'refunded']);
                        $payment->order->update([
                            'payment_status' => 'refunded',
                            'status'         => Order::STATUS_CANCELLED,
                            'canceled_at'    => $payment->order->canceled_at ?? now(),
                            'cancel_reason'  => 'Payment refunded via Razorpay.',
                        ]);

                        if ($rzpRefundId) {
                            RefundRequest::where('order_id', $payment->order->id)
                                ->whereIn('status', ['APPROVED', 'COMPLETED'])
                                ->update([
                                    'status'                 => 'COMPLETED',
                                    'razorpay_refund_id'     => $rzpRefundId,
                                    'razorpay_refund_status' => $refundStatus,
                                    'refunded_at'            => now(),
                                ]);
                        }

                        Log::info("Razorpay webhook marked order as refunded: {$payment->order->order_reference}");
                    }
                }
                break;

            default:
                Log::info("Razorpay Webhook unhandled event type: {$eventType}");
                break;
        }

        try {
            RazorpayWebhookEvent::recordProcessed($eventId, $eventType, $eventData);
        } catch (\Throwable $e) {
            Log::warning("Failed to record Razorpay webhook event {$eventId}: " . $e->getMessage());
        }

        return response()->json([
            'status'   => 'success',
            'event_id' => $eventId,
        ], 200);
    }

    private function resolveOrder(?string $orderReference, ?string $razorpayOrderId): ?Order
    {
        if (!empty($orderReference)) {
            $order = Order::where('order_reference', $orderReference)->first();
            if ($order) {
                return $order;
            }
        }

        if (!empty($razorpayOrderId)) {
            return Order::where('payment_reference', $razorpayOrderId)->first();
        }

        return null;
    }
}
