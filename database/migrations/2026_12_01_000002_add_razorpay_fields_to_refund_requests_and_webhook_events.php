<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('razorpay_webhook_events')) {
            Schema::create('razorpay_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('razorpay_event_id')->unique();
                $table->string('event_type')->index();
                $table->json('payload')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['razorpay_event_id', 'event_type']);
            });
        }

        if (Schema::hasTable('refund_requests')) {
            Schema::table('refund_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('refund_requests', 'razorpay_refund_id')) {
                    $table->string('razorpay_refund_id')->nullable()->unique()->after('status');
                }
                if (!Schema::hasColumn('refund_requests', 'razorpay_refund_status')) {
                    $table->string('razorpay_refund_status')->nullable()->after('razorpay_refund_id');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_webhook_events');

        if (Schema::hasTable('refund_requests')) {
            Schema::table('refund_requests', function (Blueprint $table) {
                if (Schema::hasColumn('refund_requests', 'razorpay_refund_status')) {
                    $table->dropColumn('razorpay_refund_status');
                }
                if (Schema::hasColumn('refund_requests', 'razorpay_refund_id')) {
                    $table->dropColumn('razorpay_refund_id');
                }
            });
        }
    }
};
