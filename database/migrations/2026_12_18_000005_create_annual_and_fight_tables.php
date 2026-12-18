<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('invoice_type', 32)->default('single')->after('reference');
            $table->string('financial_year', 16)->nullable()->after('invoice_type');
            $table->index(['user_id', 'invoice_type', 'financial_year'], 'inv_user_type_fy_idx');
        });

        Schema::create('fight_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('promotion_organisation_id')->constrained('promotion_organisations')->restrictOnDelete();
            $table->string('title');
            $table->date('event_date');
            $table->string('venue');
            $table->string('city')->default('Dar es Salaam');
            $table->string('status', 32)->default('draft'); // draft, invoiced, paid, permit_issued, cancelled
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('permit_number', 40)->nullable()->unique();
            $table->string('bmt_permit_number', 80)->nullable();
            $table->timestamp('permit_issued_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('fight_bouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fight_night_id')->constrained('fight_nights')->cascadeOnDelete();
            $table->string('boxer_red_name');
            $table->string('boxer_blue_name');
            $table->string('weight_class', 120)->nullable();
            $table->unsignedTinyInteger('rounds')->default(8);
            $table->string('size', 16)->default('small'); // small, big
            $table->boolean('is_main_card')->default(false);
            $table->string('document_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fight_bouts');
        Schema::dropIfExists('fight_nights');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('inv_user_type_fy_idx');
            $table->dropColumn(['invoice_type', 'financial_year']);
        });
    }
};
