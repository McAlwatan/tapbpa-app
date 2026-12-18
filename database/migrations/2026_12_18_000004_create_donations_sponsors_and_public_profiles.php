<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('donor_name')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('show_amount_publicly')->default(false);
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('amount');
            $table->text('message')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('slip_path')->nullable();
            $table->string('status')->default('pending_payment'); // pending_payment, pending_confirmation, confirmed, rejected
            $table->boolean('is_visible_public')->default(true);
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('receipt_number')->nullable()->unique();
            $table->string('tracking_token', 64)->unique();
            $table->timestamps();

            $table->index(['status', 'is_visible_public']);
        });

        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('organization_name');
            $table->string('logo_path')->nullable();
            $table->string('website_url')->nullable();
            $table->string('contact_phone')->nullable();
            $table->unsignedBigInteger('amount');
            $table->text('message')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('slip_path')->nullable();
            $table->string('payment_status')->default('pending_payment'); // pending_payment, pending_confirmation, confirmed, rejected
            $table->string('approval_status')->default('pending'); // pending, approved, hidden, rejected
            $table->boolean('show_amount_publicly')->default(false);
            $table->integer('sort_order')->default(0);
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('tracking_token', 64)->unique();
            $table->timestamps();

            $table->index(['payment_status', 'approval_status', 'sort_order']);
        });

        Schema::create('public_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('group_type'); // current_leader, past_leader, patron_local, patron_international, advisory_board
            $table->string('name');
            $table->string('role_sw');
            $table->string('role_en');
            $table->string('years_served')->nullable();
            $table->text('bio_sw')->nullable();
            $table->text('bio_en')->nullable();
            $table->string('photo_path')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['group_type', 'is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_profiles');
        Schema::dropIfExists('sponsors');
        Schema::dropIfExists('donations');
    }
};
