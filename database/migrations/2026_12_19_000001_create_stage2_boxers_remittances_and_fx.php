<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('exchange_rate_usd', 12, 2)->nullable()->after('currency');
            $table->decimal('amount_usd', 12, 2)->nullable()->after('exchange_rate_usd');
        });

        Schema::create('boxers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('full_name');
            $table->string('nickname')->nullable();
            $table->string('weight_class', 120)->nullable();
            $table->string('boxrec_id', 60)->nullable();
            $table->string('passport_number', 60)->nullable();
            $table->string('license_number', 60)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('boxer_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('boxer_id')->constrained('boxers')->cascadeOnDelete();
            $table->string('destination_country', 120);
            $table->string('destination_city', 120)->nullable();
            $table->string('opponent_name')->nullable();
            $table->string('promoter_or_event')->nullable();
            $table->date('travel_date');
            $table->date('fight_date')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status', 32)->default('draft'); // draft, invoiced, confirmed, cancelled
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('confirmation_number', 40)->nullable()->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('remittances', function (Blueprint $table) {
            $table->id();
            $table->string('receiver', 40); // bmt, boxers_association
            $table->string('period_label', 80);
            $table->unsignedBigInteger('amount');
            $table->date('remitted_on');
            $table->string('bank_reference', 120);
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['receiver', 'remitted_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remittances');
        Schema::dropIfExists('boxer_trips');
        Schema::dropIfExists('boxers');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['exchange_rate_usd', 'amount_usd']);
        });
    }
};
