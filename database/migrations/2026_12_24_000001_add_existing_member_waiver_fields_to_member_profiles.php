<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('member_profiles', 'is_existing_member')) {
                $table->boolean('is_existing_member')->default(false)->after('status');
                $table->string('legacy_member_number', 80)->nullable()->after('is_existing_member');
                $table->string('legacy_joined_year', 10)->nullable()->after('legacy_member_number');
                $table->timestamp('existing_register_confirmed_at')->nullable()->after('legacy_joined_year');
                $table->foreignId('existing_register_confirmed_by')->nullable()->after('existing_register_confirmed_at')->constrained('users')->nullOnDelete();
                $table->timestamp('registration_waived_at')->nullable()->after('existing_register_confirmed_by');
                $table->foreignId('registration_waived_by')->nullable()->after('registration_waived_at')->constrained('users')->nullOnDelete();
                $table->text('registration_waiver_note')->nullable()->after('registration_waived_by');
                $table->string('annual_covered_until_fy', 16)->nullable()->after('registration_waiver_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            foreach (['existing_register_confirmed_by', 'registration_waived_by'] as $fk) {
                if (Schema::hasColumn('member_profiles', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            $cols = [
                'is_existing_member',
                'legacy_member_number',
                'legacy_joined_year',
                'existing_register_confirmed_at',
                'registration_waived_at',
                'registration_waiver_note',
                'annual_covered_until_fy',
            ];
            $rem = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('member_profiles', $c)));
            if ($rem !== []) {
                $table->dropColumn($rem);
            }
        });
    }
};
