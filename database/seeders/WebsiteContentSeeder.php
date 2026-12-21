<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\NewsPost;
use App\Models\PublicProfile;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class WebsiteContentSeeder extends Seeder
{
    public function run(): void
    {
        // Populate official TAPBPA CRDB bank settings if not yet set.
        if (Schema::hasTable('settings')) {
            $defaults = [
                'bank_name' => 'CRDB Bank',
                'bank_account_name' => 'TAPBPA',
                'bank_account_number' => '0150762188000',
            ];
            foreach ($defaults as $key => $val) {
                $existing = Setting::where('key', $key)->first();
                if ($existing && blank($existing->value)) {
                    $existing->update(['value' => $val]);
                } elseif (! $existing) {
                    Setting::create(['key' => $key, 'value' => $val]);
                }
            }
        }

        // Seed Upcoming & Past Fights (idempotent by slug).
        $events = [
            [
                'slug' => 'dar-es-salaam-championship-fight-night-2027',
                'title' => 'Dar es Salaam Championship Fight Night',
                'bout_headline' => 'Main Event: East Africa Super Welterweight Title Bout',
                'weight_class' => 'Super Welterweight — 12 Rounds (BUTI Sanctioned)',
                'event_date' => now()->addDays(24)->setTime(19, 0),
                'venue' => 'Next Door Arena, Masaki',
                'city' => 'Dar es Salaam',
                'promoter_name' => 'TAPBPA Sanctioned Promoters',
                'status' => 'upcoming',
                'is_featured' => true,
                'is_published' => true,
                'poster_path' => 'images/hero-ring.jpg',
                'summary' => 'Usiku mkubwa wa ngumi za kulipwa jijini Dar es Salaam ukikutanisha mabondia mahiri wa Afrika Mashariki chini ya usimamizi rasmi wa TAPBPA na Baraza la Michezo la Taifa (BMT). Mapambano sita ya utangulizi yatatangulia pambano kuu.',
                'ticket_info' => 'VIP TZS 50,000 | Regular TZS 15,000',
            ],
            [
                'slug' => 'keko-rising-stars-pro-boxing-showcase',
                'title' => 'Keko Rising Stars Pro Boxing Showcase',
                'bout_headline' => 'Lightweight National Eliminator — 10 Rounds',
                'weight_class' => 'Lightweight — 10 Rounds',
                'event_date' => now()->addDays(42)->setTime(17, 30),
                'venue' => 'PTA Hall, Sabasaba',
                'city' => 'Dar es Salaam',
                'promoter_name' => 'Coastal Boxing Promotions',
                'status' => 'upcoming',
                'is_featured' => false,
                'is_published' => true,
                'poster_path' => 'images/hero-ring.jpg',
                'summary' => 'Jukwaa rasmi la kuibua vipaji vipya vya ngumi za kulipwa Tanzania, likiwa na vibali kamili vya BMT na usimamizi wa mawakala waliosajiliwa na TAPBPA.',
                'ticket_info' => 'Kiingilio kuanzia TZS 10,000',
            ],
            [
                'slug' => 'mwanza-lake-zone-boxing-gala',
                'title' => 'Mwanza Lake Zone Boxing Gala',
                'bout_headline' => 'Middleweight Regional Challenge — 8 Rounds',
                'weight_class' => 'Middleweight — 8 Rounds',
                'event_date' => now()->addDays(65)->setTime(18, 0),
                'venue' => 'CCM Kirumba Grounds',
                'city' => 'Mwanza',
                'promoter_name' => 'Lake Zone Fight House',
                'status' => 'upcoming',
                'is_featured' => false,
                'is_published' => true,
                'poster_path' => 'images/hero-ring.jpg',
                'summary' => 'Ngumi za kulipwa zinarudi Kanda ya Ziwa kwa ushirikiano wa mapromota wanachama wa TAPBPA na maofisa wa michezo mkoa wa Mwanza.',
                'ticket_info' => 'Taarifa za tiketi zitatangazwa hivi karibuni',
            ],
            [
                'slug' => 'independence-pro-boxing-classic',
                'title' => 'Independence Pro Boxing Classic',
                'bout_headline' => 'Welterweight 10-Round Main Event',
                'weight_class' => 'Welterweight — 10 Rounds',
                'event_date' => now()->subDays(18)->setTime(19, 0),
                'venue' => 'Ubungo Plaza Hall',
                'city' => 'Dar es Salaam',
                'promoter_name' => 'Dar Pro Boxing Promotions',
                'status' => 'completed',
                'is_featured' => false,
                'is_published' => true,
                'poster_path' => 'images/hero-ring.jpg',
                'summary' => 'Pambano la kusherehekea Uhuru lililokutanisha mabondia 14 katika mapambano 7 ya kusisimua.',
                'result_summary' => 'Pambano kuu lilikamilika kwa ushindi wa TKO raundi ya 7. Mapambano yote 7 yaliendeshwa kwa ufanisi na kufuata kanuni za BMT na TAPBPA.',
            ],
            [
                'slug' => 'arusha-highland-knockout-series',
                'title' => 'Arusha Highland Knockout Series',
                'bout_headline' => 'Featherweight 8-Round Invitational',
                'weight_class' => 'Featherweight — 8 Rounds',
                'event_date' => now()->subDays(52)->setTime(18, 0),
                'venue' => 'Sheikh Amri Abeid Stadium',
                'city' => 'Arusha',
                'promoter_name' => 'Northern Ring Promotions',
                'status' => 'completed',
                'is_featured' => false,
                'is_published' => true,
                'poster_path' => 'images/hero-ring.jpg',
                'summary' => 'Mfululizo wa mapambano ya ngumi za kulipwa Kanda ya Kaskazini ukihusisha mabondia kutoka Arusha, Moshi na Dar es Salaam.',
                'result_summary' => 'Ushindi wa pointi za pamoja (Unanimous Decision: 78-74, 79-73, 78-74) baada ya raundi 8 za ushindani mkubwa.',
            ],
        ];

        foreach ($events as $data) {
            Event::firstOrCreate(['slug' => $data['slug']], $data);
        }

        // Seed News & Updates.
        $posts = [
            [
                'slug' => 'uzinduzi-wa-mfumo-wa-kidijitali-wa-tapbpa',
                'title' => 'TAPBPA Yazindua Mfumo Rasmi wa Kidijitali wa Usajili na Malipo',
                'category' => 'announcement',
                'excerpt' => 'Mapromota na mawakala wote wa ngumi za kulipwa Tanzania sasa wanaweza kuomba uanachama, kulipa ada na kupata risiti zenye uthibitisho wa QR mtandaoni.',
                'body' => "Chama cha Wakuzaji na Mawakala wa Ngumi za Kulipwa Tanzania (TAPBPA — Usajili NSC 12961) kinawatangazia wadau wote wa mchezo wa ngumi za kulipwa kuwa mfumo rasmi wa kidijitali umeanza kutumika.\n\nKupitia tovuti ya tapbpa.co.tz, mapromota na mawakala wanaweza:\n- Kuwasilisha maombi ya uanachama pamoja na nyaraka zinazohitajika (NIDA, cheti cha polisi, na vibali husika).\n- Kufuatilia hatua ya uhakiki kutoka kwa Katibu na Mwenyekiti moja kwa moja.\n- Kulipa ada ya usajili (TZS 280,000), ada ya mwaka ya TAPBPA (TZS 30,000), na ada za vibali vya mapambano kwa uwazi.\n- Kupata risiti rasmi ya kielektroniki yenye msimbo wa uthibitisho.\n\nUongozi wa TAPBPA unawahimiza wanachama wote kukamilisha usajili wao mapema ili kuimarisha weledi na uwazi katika mchezo wa ngumi za kulipwa nchini.",
                'cover_image' => 'images/hero-ring.jpg',
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ],
            [
                'slug' => 'mwongozo-wa-vibali-vya-mapambano-na-ada-za-bmt',
                'title' => 'Mwongozo wa Vibali vya Mapambano (BUTI) na Ada za Mwaka za BMT',
                'category' => 'bmt_update',
                'excerpt' => 'Ofisi ya Katibu Mkuu inawakumbusha mapromota taratibu za kuomba vibali vya mapambano madogo na makubwa pamoja na ada ya BMT kabla ya tarehe ya pambano.',
                'body' => "Ili kuhakikisha kila pambano la ngumi za kulipwa linaendeshwa kisheria na kwa usalama wa mabondia, TAPBPA inawakumbusha mapromota wote kufuata viwango rasmi vya ada na taratibu:\n\n1. Ada ya Usajili wa Uanachama: TZS 280,000 (mara moja).\n2. Ada ya Mwaka ya TAPBPA: TZS 30,000 (mwaka wa fedha unaanza 1 Julai).\n3. Ada ya Mwaka ya BMT: TZS 100,000.\n4. Pambano Dogo (Small Fight): TZS 50,000.\n5. Pambano Kubwa (Big Fight): TZS 150,000.\n6. Kibali cha BMT kwa Pambano: TZS 100,000.\n7. Tozo ya Mabondia (Boxers Levy): TZS 5,000 kwa bondia.\n\nMalipo yote yanapaswa kufanyika kupitia akaunti rasmi ya TAPBPA (CRDB Bank: 0150762188000) au kupitia ankara rasmi ndani ya mfumo wa TAPBPA.",
                'cover_image' => 'images/hero-ring.jpg',
                'is_published' => true,
                'published_at' => now()->subDays(7),
            ],
            [
                'slug' => 'maandalizi-ya-dar-es-salaam-championship-fight-night',
                'title' => 'Maandalizi ya Dar es Salaam Championship Fight Night Yakamilika kwa Asilimia 90',
                'category' => 'fight_news',
                'excerpt' => 'Kamati ya ufundi na mapromota wanachama wamekutana Keko B kukagua ratiba ya kupima uzito, usalama wa ulingo na vibali vya mabondia.',
                'body' => "Maandalizi ya usiku mkubwa wa ngumi za kulipwa — Dar es Salaam Championship Fight Night — yamefikia hatua za mwisho baada ya kikao cha pamoja kati ya uongozi wa TAPBPA, mapromota waandaaji, na maofisa wa BMT.\n\nZoezi rasmi la kupima uzito (Official Weigh-In) litafanyika siku moja kabla ya pambano na litahudhuriwa na waandishi wa habari na madaktari wa michezo. Mashabiki wanahimizwa kuhudhuria kwa wingi kuunga mkono ngumi za kulipwa za Tanzania.",
                'cover_image' => 'images/hero-ring.jpg',
                'is_published' => true,
                'published_at' => now()->subDays(12),
            ],
            [
                'slug' => 'taratibu-za-mabondia-wanaokwenda-nje-ya-nchi',
                'title' => 'Taratibu za Mawakala Kuwapeleka Mabondia Kupigana Nje ya Nchi',
                'category' => 'press_release',
                'excerpt' => 'Mawakala wote wanaotuma mabondia kushiriki mapambano ya kimataifa wanakumbushwa kuwasilisha mikataba na maombi ya vibali mapema.',
                'body' => "TAPBPA inasisitiza kuwa maslahi, afya na haki za kimkataba za mabondia wa Tanzania wanaokwenda kupigana nje ya nchi ndio kipaumbele cha kwanza.\n\nMawakala wote waliosajiliwa wanapaswa kuwasilisha nakala ya mkataba wa pambano, barua ya mwaliko kutoka kwa promota wa nje, na uthibitisho wa bima/afya ya bondia katika ofisi ya TAPBPA ili kuwezesha kibali cha kusafiri kwa wakati.",
                'cover_image' => 'images/hero-ring.jpg',
                'is_published' => true,
                'published_at' => now()->subDays(20),
            ],
        ];

        foreach ($posts as $data) {
            NewsPost::firstOrCreate(['slug' => $data['slug']], $data);
        }

        // Seed Gallery Items.
        $gallery = [
            [
                'title' => 'Championship Ring — Dar es Salaam Fight Night',
                'category' => 'fights',
                'caption' => 'Ulingo rasmi wa ngumi za kulipwa chini ya usimamizi wa TAPBPA na BMT jijini Dar es Salaam.',
                'image_path' => 'images/hero-ring.jpg',
                'event_date' => now()->subDays(18)->toDateString(),
                'sort_order' => 1,
                'is_published' => true,
            ],
            [
                'title' => 'Official Pre-Fight Weigh-In & Face-Off',
                'category' => 'weigh_ins',
                'caption' => 'Mabondia wakipima uzito rasmi mbele ya maofisa wa BMT, mapromota na mawakala.',
                'image_path' => 'images/hero-ring.jpg',
                'event_date' => now()->subDays(19)->toDateString(),
                'sort_order' => 2,
                'is_published' => true,
            ],
            [
                'title' => 'TAPBPA General Assembly — Keko B, Dar es Salaam',
                'category' => 'leadership',
                'caption' => 'Mkutano wa mapromota na mawakala wanachama wa TAPBPA wakijadili kalenda ya mapambano.',
                'image_path' => 'images/hero-ring.jpg',
                'event_date' => now()->subDays(35)->toDateString(),
                'sort_order' => 3,
                'is_published' => true,
            ],
            [
                'title' => 'Press Conference & Bout Announcement',
                'category' => 'events',
                'caption' => 'Mkutano na waandishi wa habari kutangaza pambano kuu la ubingwa Afrika Mashariki.',
                'image_path' => 'images/hero-ring.jpg',
                'event_date' => now()->subDays(10)->toDateString(),
                'sort_order' => 4,
                'is_published' => true,
            ],
        ];

        foreach ($gallery as $data) {
            GalleryItem::firstOrCreate(['title' => $data['title']], $data);
        }

        // Seed Current Executive Committee (2026-2030) and Local Patrons (Walezi).
        if (Schema::hasTable('public_profiles')) {
            $profiles = [
                [
                    'group_type' => 'current_leader',
                    'sort_order' => 1,
                    'name' => 'Samwel Sumwa',
                    'role_sw' => 'Mwenyekiti',
                    'role_en' => 'Chairperson',
                    'years_served' => '2026–2030',
                    'bio_sw' => 'Mwenyekiti mpya wa Chama cha Wakuzaji na Mawakala wa Ngumi za Kulipwa Tanzania (TAPBPA) kwa kipindi cha uongozi cha 2026–2030, akiongoza mageuzi ya uwazi, usajili na vibali vya kidijitali, na kukuza hadhi ya ngumi za kulipwa ndani na nje ya Tanzania.',
                    'bio_en' => 'Elected to lead the Tanzania Association of Professional Boxing Promoters and Agents (TAPBPA) for the 2026–2030 term, championing transparent governance, modern digital licensing, and stronger international pathways for Tanzanian professional boxing.',
                    'photo_path' => 'profiles/chairman.jpg',
                    'is_published' => true,
                ],
                [
                    'group_type' => 'current_leader',
                    'sort_order' => 2,
                    'name' => 'Priscilla Mollel',
                    'role_sw' => 'Katibu Mkuu',
                    'role_en' => 'General Secretary',
                    'years_served' => '2026–2030',
                    'bio_sw' => null,
                    'bio_en' => null,
                    'photo_path' => 'profiles/katibu-mkuu.jpg',
                    'is_published' => true,
                ],
                [
                    'group_type' => 'current_leader',
                    'sort_order' => 3,
                    'name' => 'Kaike Siraju',
                    'role_sw' => 'Naibu Katibu',
                    'role_en' => 'Deputy Secretary',
                    'years_served' => '2026–2030',
                    'bio_sw' => null,
                    'bio_en' => null,
                    'photo_path' => 'profiles/katibu-msaidizi.jpg',
                    'is_published' => true,
                ],
                [
                    'group_type' => 'current_leader',
                    'sort_order' => 4,
                    'name' => 'Abdul Salim',
                    'role_sw' => 'Mweka Hazina',
                    'role_en' => 'Treasurer',
                    'years_served' => '2026–2030',
                    'bio_sw' => null,
                    'bio_en' => null,
                    'photo_path' => 'profiles/mweka-hazina.jpg',
                    'is_published' => true,
                ],
                [
                    'group_type' => 'current_leader',
                    'sort_order' => 5,
                    'name' => 'Said S. Hoffu',
                    'role_sw' => 'Mjumbe wa Kamati Kuu',
                    'role_en' => 'Executive Committee Member',
                    'years_served' => '2026–2030',
                    'bio_sw' => null,
                    'bio_en' => null,
                    'photo_path' => 'profiles/mjumbe-1.jpg',
                    'is_published' => true,
                ],
                [
                    'group_type' => 'current_leader',
                    'sort_order' => 6,
                    'name' => 'Siah D. Mosha',
                    'role_sw' => 'Mjumbe wa Kamati Kuu',
                    'role_en' => 'Executive Committee Member',
                    'years_served' => '2026–2030',
                    'bio_sw' => null,
                    'bio_en' => null,
                    'photo_path' => 'profiles/mjumbe-2.jpg',
                    'is_published' => true,
                ],
                [
                    'group_type' => 'current_leader',
                    'sort_order' => 7,
                    'name' => 'Latifah O. Jabir',
                    'role_sw' => 'Mjumbe wa Kamati Kuu',
                    'role_en' => 'Executive Committee Member',
                    'years_served' => '2026–2030',
                    'bio_sw' => null,
                    'bio_en' => null,
                    'photo_path' => 'profiles/mjumbe-3.jpg',
                    'is_published' => true,
                ],
                [
                    'group_type' => 'patron_local',
                    'sort_order' => 1,
                    'name' => 'Evarist E. Ngalya (Mopao)',
                    'role_sw' => 'Mlezi wa Ndani',
                    'role_en' => 'Local Patron',
                    'years_served' => null,
                    'bio_sw' => 'Mlezi wa ndani wa TAPBPA anayeunga mkono maendeleo, nidhamu na ukuaji wa ngumi za kulipwa nchini Tanzania.',
                    'bio_en' => 'Local Patron (Mlezi) supporting the growth, integrity, and advancement of professional boxing in Tanzania.',
                    'photo_path' => 'profiles/patron-evarist-ngalya.jpg',
                    'is_published' => true,
                ],
            ];

            foreach ($profiles as $data) {
                PublicProfile::updateOrCreate(
                    [
                        'group_type' => $data['group_type'],
                        'sort_order' => $data['sort_order'],
                    ],
                    $data,
                );
            }
        }
    }
}
