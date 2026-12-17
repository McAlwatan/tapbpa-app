<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_type_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('TZS');
            $table->string('status')->default('unpaid')->index();
            $table->string('control_number')->nullable()->index();
            $table->string('receipt_number')->nullable()->unique();
            $table->string('verify_token', 64)->unique();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel')->default('clickpesa_ussd'); // clickpesa_ussd, clickpesa_billpay, manual_bank
            $table->string('provider_reference')->nullable()->unique();
            $table->string('payer_phone')->nullable();
            $table->unsignedBigInteger('amount');
            $table->date('paid_date')->nullable();
            $table->string('slip_path')->nullable();
            $table->string('slip_hash', 64)->nullable()->unique();
            $table->string('status')->default('pending')->index(); // pending, confirmed, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_submissions');
        Schema::dropIfExists('invoices');
    }
};
