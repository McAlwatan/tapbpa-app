<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->string('brela_entity_type', 24)->default('business_name')->after('brela_number');
            $table->timestamp('brela_verified_at')->nullable()->after('brela_entity_type');
            $table->foreignId('brela_verified_by')->nullable()->after('brela_verified_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('promotion_organisations', function (Blueprint $table) {
            $table->string('brela_entity_type', 24)->default('business_name')->after('brela_number');
            $table->timestamp('brela_verified_at')->nullable()->after('brela_entity_type');
            $table->foreignId('brela_verified_by')->nullable()->after('brela_verified_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('promotion_organisations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brela_verified_by');
            $table->dropColumn(['brela_entity_type', 'brela_verified_at']);
        });

        Schema::table('member_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brela_verified_by');
            $table->dropColumn(['brela_entity_type', 'brela_verified_at']);
        });
    }
};
