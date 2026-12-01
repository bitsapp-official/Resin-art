<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RazorpayRefundService
{
    /**
     * Process an online refund via Razorpay API for an admin-approved RefundRequest.
     */
    public static function processRefund(RefundRequest $refundRequest): array
    {
        if (!empty($refundRequest->razorpay_refund_id) && $refundRequest->status === 'COMPLETED') {
            Log::info("RefundRequest #{$refundRequest->id} already processed via Razorpay ID: {$refundRequest->razorpay_refund_id}.");

            return [
                'success'            => true,
                'already_refunded'   => true,
                'razorpay_refund_id' => $refundRequest->razorpay_refund_id,
            ];
        }

        if ($refundRequest->status !== 'APPROVED') {
            throw new \Exception("Refund cannot be processed: Refund Request #{$refundRequest->id} must be APPROVED by Admin first (current status: {$refundRequest->status}).");
        }

        $order = $refundRequest->order;
        if (!$order) {
            throw new \Exception("Cannot process refund: No linked order found for RefundRequest #{$refundRequest->id}.");
        }

        $refundAmount = (float) $refundRequest->amount;
        if ($refundAmount <= 0) {
            throw new \Exception("Invalid refund amount: ₹{$refundAmount}. Amount must be greater than zero.");
        }

        $razorpay = app(RazorpayService::class);
        if (!$razorpay->isConfigured()) {
            throw new \Exception('Razorpay API credentials are not configured in environment.');
        }

        $paymentReference = self::resolveRazorpayPaymentReference($order, $razorpay);
        if (!$paymentReference) {
            throw new \Exception("Cannot process refund: Order {$order->order_reference} does not have a valid Razorpay payment ID.");
        }

        $amountSubunits = (int) round($refundAmount * 100);

        try {
            $razorpayRefund = $razorpay->createRefund($paymentReference, $amountSubunits, [
                'order_reference'   => $order->order_reference,
                'refund_request_id' => (string) $refundRequest->id,
            ]);
        } catch (\Throwable $e) {
            Log::error("Razorpay Refund API failed for Order {$order->order_reference}: " . $e->getMessage());
            throw new \Exception('Razorpay Refund Failed: ' . $e->getMessage());
        }

        $refundId = $razorpayRefund['id'] ?? null;
        $refundStatus = $razorpayRefund['status'] ?? 'processed';

        if (empty($refundId)) {
            throw new \Exception('Razorpay Refund Failed: No refund ID returned by gateway.');
        }

        DB::transaction(function () use ($refundRequest, $order, $refundId, $refundStatus, $refundAmount) {
            $refundRequest->update([
                'status'                 => 'COMPLETED',
                'razorpay_refund_id'     => $refundId,
                'razorpay_refund_status' => $refundStatus,
                'refunded_at'            => now(),
                'admin_notes'            => trim(($refundRequest->admin_notes ? $refundRequest->admin_notes . "\n" : '') . "Razorpay Refund ID: {$refundId} (Status: {$refundStatus})"),
            ]);

            Payment::where('order_id', $order->id)->update([
                'status' => 'refunded',
            ]);

            $order->update([
                'payment_status' => 'refunded',
                'status'         => Order::STATUS_CANCELLED,
                'canceled_at'    => $order->canceled_at ?? now(),
                'cancel_reason'  => $order->cancel_reason ?: 'Order cancelled and refunded via Razorpay.',
            ]);

            if ($order->user_id) {
                try {
                    \App\Models\CustomerNotification::create([
                        'user_id' => $order->user_id,
                        'title'   => 'Refund Processed via Razorpay',
                        'message' => "Your refund of ₹" . number_format($refundAmount, 2) . " for order {$order->order_reference} has been issued via Razorpay (Refund ID: {$refundId}).",
                        'type'    => 'order',
                        'data'    => ['order_reference' => $order->order_reference],
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Customer in-app notification error on refund: ' . $e->getMessage());
                }
            }

            Log::info("Order {$order->order_reference} successfully refunded via Razorpay ID {$refundId} for ₹{$refundAmount}.");
        });

        return [
            'success'            => true,
            'razorpay_refund_id' => $refundId,
            'status'             => $refundStatus,
            'amount'             => $refundAmount,
        ];
    }

    /**
     * Resolve the authoritative Razorpay Payment ID (`pay_...`) from Payment logs or Order reference.
     */
    private static function resolveRazorpayPaymentReference(Order $order, RazorpayService $razorpay): ?string
    {
        $payment = Payment::where('order_id', $order->id)
            ->where('provider', 'razorpay')
            ->orderByDesc('id')
            ->first();

        if ($payment && str_starts_with((string) $payment->payment_reference, 'pay_')) {
            return $payment->payment_reference;
        }

        if (!empty($order->payment_reference) && str_starts_with((string) $order->payment_reference, 'pay_')) {
            return $order->payment_reference;
        }

        // Fallback: If order stores a Razorpay Order ID (`order_...`), look up captured payment on Razorpay
        $orderCandidate = $order->payment_reference ?: ($payment?->payload['razorpay_order_id'] ?? null);
        if ($orderCandidate && str_starts_with((string) $orderCandidate, 'order_')) {
            try {
                $orderPayments = $razorpay->fetchOrderPayments($orderCandidate);
                foreach ($orderPayments['items'] ?? [] as $item) {
                    if (($item['status'] ?? null) === 'captured' && !empty($item['id'])) {
                        return $item['id'];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to resolve Razorpay payment for {$orderCandidate}: " . $e->getMessage());
            }
        }

        return $order->payment_reference ?: $payment?->payment_reference;
    }
}
