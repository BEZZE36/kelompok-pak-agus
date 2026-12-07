<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Booking domain: coupons, bookings, booking items, payments, tickets.
     */
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('discount_type')->default('percentage'); // percentage, fixed
            $table->decimal('discount_value', 10, 2);
            $table->decimal('min_order_amount', 12, 2)->nullable();
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->integer('usage_limit')->nullable();
            $table->integer('used_count')->default(0);
            $table->integer('per_user_limit')->nullable();
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('applicable_destinations')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();

            // Visit information
            $table->date('visit_date');
            $table->time('visit_time')->nullable();

            // Leader information (ketua rombongan)
            $table->string('leader_name');
            $table->string('leader_nik', 20)->nullable();
            $table->string('leader_phone');
            $table->string('leader_email');
            $table->string('leader_address')->nullable();

            // Visitor counts
            $table->unsignedInteger('total_visitors')->default(0);
            $table->unsignedInteger('total_adults')->default(0);
            $table->unsignedInteger('total_children')->default(0);
            $table->unsignedInteger('total_seniors')->default(0);

            // Vehicle counts
            $table->unsignedInteger('total_motorcycles')->default(0);
            $table->unsignedInteger('total_cars')->default(0);
            $table->unsignedInteger('total_buses')->default(0);

            $table->text('special_requests')->nullable();

            // Pricing
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->string('discount_code')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);

            // Status: pending, awaiting_cash, paid, confirmed, used, cancelled, expired, refunded
            $table->string('status')->default('pending');
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->nullable();

            $table->text('cancel_reason')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('expired_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['visit_date', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->timestamp('used_at');
            $table->timestamps();
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_price_id')->constrained()->cascadeOnDelete();
            $table->string('category');
            $table->string('label');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();

            // Midtrans transaction info
            $table->string('transaction_id')->unique()->nullable();
            $table->string('order_id')->unique();
            $table->string('snap_token')->nullable();

            // Payment details (cash, bank_transfer, qris, gopay, shopeepay, cstore, credit_card, other, free)
            $table->string('payment_type')->nullable();
            $table->string('payment_channel')->nullable();

            // VA/payment numbers
            $table->string('va_number')->nullable();
            $table->string('payment_code')->nullable();
            $table->string('qr_code_url')->nullable();

            $table->decimal('gross_amount', 12, 2);

            // Status: pending, success, failed, expired, refunded, challenge, deny
            $table->string('status')->default('pending');

            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();

            // Midtrans response storage
            $table->json('snap_response')->nullable();
            $table->json('notification_response')->nullable();
            $table->text('midtrans_response')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('payment_type');
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('ticket_code')->unique();
            $table->string('qr_code_path')->nullable();
            $table->text('qr_data')->nullable();

            $table->date('valid_date');
            $table->unsignedInteger('total_persons')->default(1);

            // Status: valid, used, expired, cancelled
            $table->string('status')->default('valid');

            $table->timestamp('used_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('validation_notes')->nullable();

            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('last_downloaded_at')->nullable();

            $table->timestamps();

            $table->index(['valid_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('coupons');
    }
};
