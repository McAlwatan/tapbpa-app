<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label_sw');
            $table->string('label_en');
            $table->text('value')->nullable();
            $table->string('type')->default('text');   // text or number
            $table->text('help_sw')->nullable();
            $table->text('help_en')->nullable();
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['bank_name', 'Jina la benki', 'Bank name', 'CRDB Bank', 'text', null, null],
            ['bank_account_name', 'Jina la akaunti', 'Account name', 'TAPBPA', 'text', null, null],
            ['bank_account_number', 'Namba ya akaunti', 'Account number', null, 'text', 'Inaonyeshwa kwenye kila ankara.', 'Shown on every invoice.'],
            ['bank_swift', 'SWIFT code (malipo kutoka nje)', 'SWIFT code (payments from abroad)', null, 'text', null, null],
            ['usd_rate', 'Kiwango cha dola kuwa shilingi', 'US dollar to shilling rate', null, 'number', 'Mweka Hazina anakiweka. Kinafungwa kwenye kila ankara ya malipo kutoka nje.', 'Set by the Mweka Hazina. It is locked on each invoice for payments from abroad.'],
            ['year_start_month', 'Mwezi ambao mwaka wa fedha unaanza', 'Month the financial year starts', '7', 'number', 'Julai ni 7.', 'July is 7.'],
        ];

        foreach ($rows as [$key, $sw, $en, $value, $type, $helpSw, $helpEn]) {
            DB::table('settings')->insert([
                'key' => $key, 'label_sw' => $sw, 'label_en' => $en, 'value' => $value, 'type' => $type,
                'help_sw' => $helpSw, 'help_en' => $helpEn, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
