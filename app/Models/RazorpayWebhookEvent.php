<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RazorpayWebhookEvent extends Model
{
    protected $fillable = [
        'razorpay_event_id',
        'event_type',
        'payload',
        'processed_at',
    ];

    protected $casts = [
        'payload'      => 'array',
        'processed_at' => 'datetime',
    ];

    public static function hasBeenProcessed(string $eventId): bool
    {
        return static::where('razorpay_event_id', $eventId)->exists();
    }

    public static function recordProcessed(string $eventId, string $eventType, ?array $payload = null): self
    {
        return static::firstOrCreate(
            ['razorpay_event_id' => $eventId],
            [
                'event_type'   => $eventType,
                'payload'      => $payload,
                'processed_at' => now(),
            ]
        );
    }
}
