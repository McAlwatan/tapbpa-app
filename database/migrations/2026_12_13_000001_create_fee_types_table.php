<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name_sw');
            $table->string('name_en');
            $table->unsignedBigInteger('amount')->nullable();   // TZS. Empty means "not decided yet".
            $table->string('unit');                              // member, member_year, fight, boxer, organisation, trip
            $table->string('payer');                             // promoter, agent, both
            $table->string('beneficiary');                       // tapbpa, bmt, boxers_association
            $table->boolean('is_active')->default(false);
            $table->text('note_sw')->nullable();
            $table->text('note_en')->nullable();
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['registration', 'Ada ya usajili na kiingilio', 'Registration and entry fee', 280000, 'member', 'both', 'tapbpa', true, null, null],
            ['annual_tapbpa', 'Ada ya mwaka ya TAPBPA', 'TAPBPA annual fee', 30000, 'member_year', 'both', 'tapbpa', true, 'Inalipwa kila Julai.', 'Due every July.'],
            ['annual_bmt', 'Ada ya mwaka ya BMT', 'BMT annual fee', 100000, 'member_year', 'both', 'bmt', true, 'TAPBPA inakusanya kisha inapeleka BMT.', 'TAPBPA collects it and passes it on to BMT.'],
            ['permit_small', 'Kibali cha pambano dogo (TAPBPA)', 'Fight permit, small fight (TAPBPA)', 50000, 'fight', 'promoter', 'tapbpa', true, null, null],
            ['permit_big', 'Kibali cha pambano kubwa (TAPBPA)', 'Fight permit, big fight (TAPBPA)', 150000, 'fight', 'promoter', 'tapbpa', true, 'Pambano kuu la usiku.', 'The main card of the night.'],
            ['bmt_permit', 'Kibali cha pambano cha BMT', 'BMT fight permit', 100000, 'fight', 'promoter', 'bmt', true, 'Tuthibitishe kama ni kwa kila pambano au kwa usiku mzima.', 'To confirm: per fight or per night.'],
            ['boxers_levy', 'Ada ya wapiganaji', 'Boxers levy', 5000, 'boxer', 'promoter', 'boxers_association', true, 'Mabondia wawili kwa kila BUTI. TAPBPA inakusanya kisha inapeleka kwa chama cha wapiganaji.', 'Two boxers per BUTI. TAPBPA collects it and passes it on to the boxers association.'],
            ['extra_organisation', 'Ada ya taasisi ya ziada', 'Extra promotion organisation fee', null, 'organisation', 'promoter', 'tapbpa', false, 'Kiasi bado hakijajulikana.', 'Amount not known yet.'],
            ['boxer_abroad', 'Ada ya bondia anayesafiri nje', 'Boxer travelling abroad fee', null, 'trip', 'agent', 'tapbpa', false, 'Kiasi na anayepata fedha bado havijajulikana.', 'Amount and who receives it are not known yet.'],
        ];

        foreach ($rows as [$code, $sw, $en, $amount, $unit, $payer, $beneficiary, $active, $noteSw, $noteEn]) {
            DB::table('fee_types')->insert([
                'code' => $code, 'name_sw' => $sw, 'name_en' => $en, 'amount' => $amount,
                'unit' => $unit, 'payer' => $payer, 'beneficiary' => $beneficiary, 'is_active' => $active,
                'note_sw' => $noteSw, 'note_en' => $noteEn, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_types');
    }
};
