<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('fee_type_id')->nullable()->constrained('fee_types')->nullOnDelete();
            $table->string('fee_code')->nullable();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_amount');
            $table->unsignedBigInteger('line_total');
            $table->string('receiver')->default('tapbpa'); // tapbpa, bmt, boxers_association
            $table->timestamps();

            $table->index(['invoice_id', 'receiver']);
        });

        Schema::create('promotion_organisations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->string('founder_name');
            $table->string('co_founder_name')->nullable();
            $table->string('brela_number');
            $table->string('bmt_number')->nullable();
            $table->string('supporting_doc_path')->nullable();
            $table->string('status')->default('pending'); // pending, approved, needs_correction, rejected
            $table->text('office_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_organisations');
        Schema::dropIfExists('invoice_lines');
    }
};
