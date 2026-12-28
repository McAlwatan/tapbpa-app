<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\FeeType;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds the top TAPBPA official accounts (with forced password change on first login)
 * and ensures the 1,000,000 TZS/yr Promoter Fund (Mfuko) fee type exists.
 */
class OfficialsSeeder extends Seeder
{
    public function run(): void
    {
        $officials = [
            ['name' => 'SAMWEL SUMWA', 'phone' => '+255784783628', 'role' => Role::Mwenyekiti, 'password' => 'Tapbpa@Chair2026'],
            ['name' => 'PRISCILLA MOLLEL', 'phone' => '+255692903810', 'role' => Role::Katibu, 'password' => 'Tapbpa@Katibu2026'],
            ['name' => 'ABDUL SALIM', 'phone' => '+255719762606', 'role' => Role::MwekaHazina, 'password' => 'Tapbpa@Hazina2026'],
        ];

        foreach ($officials as $item) {
            if (! User::where('phone', $item['phone'])->exists()) {
                User::create([
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'password' => $item['password'],
                    'role' => $item['role'],
                    'is_active' => true,
                    'must_change_password' => true,
                ]);
            }
        }

        $sample = FeeType::where('code', 'annual_tapbpa')->first();
        if ($sample && ! FeeType::where('code', 'promoter_fund')->exists()) {
            $ft = $sample->replicate();
            $ft->forceFill([
                'code' => 'promoter_fund',
                'name_sw' => 'Mfuko wa Mapromota (Kila Mwaka)',
                'name_en' => 'Promoter Fund (Annual)',
                'payer' => 'promoter',
                'amount' => 1000000,
                'is_active' => true,
            ])->save();
        }
    }
}
