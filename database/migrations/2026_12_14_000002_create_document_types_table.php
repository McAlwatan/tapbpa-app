<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name_sw');
            $table->string('name_en');
            $table->string('applies_to');            // promoter, agent or both
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['chama_mapromota', 'Waraka wa Chama cha Mapromota', 'Chama cha Mapromota document', 'promoter', 10],
            ['bmt_certificate', 'Cheti na uanachama wa BMT', 'BMT certificate and membership', 'both', 20],
        ];
        foreach ($rows as [$code, $sw, $en, $appliesTo, $sort]) {
            DB::table('document_types')->insert([
                'code' => $code, 'name_sw' => $sw, 'name_en' => $en, 'applies_to' => $appliesTo,
                'is_required' => true, 'is_active' => true, 'sort_order' => $sort,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
