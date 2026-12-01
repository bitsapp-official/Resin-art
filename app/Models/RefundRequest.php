<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_id',
        'amount',
        'reason',
        'status',
        'razorpay_refund_id',
        'razorpay_refund_status',
        'stripe_refund_id',
        'stripe_refund_status',
        'refunded_at',
        'admin_notes',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'refunded_at' => 'datetime',
    ];

    public function getGatewayRefundIdAttribute(): ?string
    {
        return $this->razorpay_refund_id ?: $this->stripe_refund_id;
    }

    public function getGatewayRefundStatusAttribute(): ?string
    {
        return $this->razorpay_refund_status ?: $this->stripe_refund_status;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
