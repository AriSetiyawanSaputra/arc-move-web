<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique('idx_orders_code');
            $table->char('access_token', 36)->unique('idx_orders_access_token');
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->foreignId('license_id')->nullable()->unique('idx_orders_license_id')->constrained('licenses')->nullOnDelete();
            $table->string('buyer_name', 100)->nullable();
            $table->string('buyer_email', 150);
            $table->string('buyer_whatsapp', 30);
            $table->unsignedInteger('amount_idr');
            $table->string('status', 20)->default('pending');
            $table->string('payment_type', 50)->nullable();
            $table->string('midtrans_transaction_id', 100)->nullable();
            $table->string('midtrans_snap_token', 120)->nullable();
            $table->json('raw_webhook_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->text('email_error')->nullable();
            $table->timestamps();

            $table->index(['order_code', 'buyer_email'], 'idx_orders_lookup');
            $table->index(['status', 'created_at'], 'idx_orders_status_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
