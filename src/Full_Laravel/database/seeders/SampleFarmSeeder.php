<?php

namespace Database\Seeders;

use App\Models\Farm;
use App\Models\Palm;
use App\Models\PalmUpdate;
use Illuminate\Database\Seeder;

/**
 * Sample content until the partner families' real palms arrive. Nothing here
 * describes a real farm or family, and every page shows a "Sample" label
 * while farms.is_sample is true. Farms sit along the Liwa crescent so the
 * map has something to show; every palm starts available.
 */
class SampleFarmSeeder extends Seeder
{
    /**
     * slug, English name, Arabic name, area, boundary [[lat, lng], ...].
     * Real palm plots along the Liwa crescent, outlined on Esri World Imagery.
     * They stay "Sample" until the partner families' own farms replace them.
     */
    public const FARMS = [
        ['sample-farm', 'Sample family farm, Liwa', 'مزرعة عائلية تجريبية، ليوا', 'West Liwa', [[23.151443, 53.602503], [23.151936, 53.603309], [23.150397, 53.604415], [23.149963, 53.603813]]],
        ['sample-farm-2', 'Sample farm 2', 'مزرعة تجريبية ٢', "Mezaira'a west", [[23.16709, 53.716606], [23.167633, 53.718558], [23.165778, 53.718933], [23.165462, 53.716981]]],
        ['sample-farm-3', 'Sample farm 3', 'مزرعة تجريبية ٣', "Mezaira'a", [[23.170187, 53.745909], [23.170808, 53.747828], [23.169054, 53.74829], [23.168542, 53.746413]]],
        ['sample-farm-4', 'Sample farm 4', 'مزرعة تجريبية ٤', "Mezaira'a east", [[23.141794, 53.837413], [23.14209, 53.838217], [23.140808, 53.839054], [23.140265, 53.837949]]],
        ['sample-farm-5', 'Sample farm 5', 'مزرعة تجريبية ٥', 'East Liwa', [[23.162153, 53.882861], [23.162074, 53.884233], [23.160555, 53.884062], [23.160624, 53.882807]]],
        ['sample-farm-6', 'Sample farm 6', 'مزرعة تجريبية ٦', 'East Liwa', [[23.15237, 53.95341], [23.152824, 53.954204], [23.151443, 53.955062], [23.15095, 53.95429]]],
        ['sample-farm-7', 'Sample farm 7', 'مزرعة تجريبية ٧', 'Hamim road', [[23.108808, 54.04124], [23.109252, 54.042572], [23.107624, 54.043431], [23.10716, 54.042067]]],
    ];

    /** English, Arabic, English story, Arabic story */
    public const VARIETIES = [
        ['Khalas', 'خلاص', 'Soft golden dates with a caramel taste, among the best-known in the UAE.', 'تمر ذهبي طري بطعم الكراميل، من أشهر الأصناف في الإمارات.'],
        ['Lulu', 'لولو', 'Small, round and very sweet.', 'تمر صغير مدوّر وحلو جدًا.'],
        ['Khenaizi', 'خنيزي', 'Dark red dates that ripen early in the season.', 'تمر أحمر داكن ينضج مبكرًا في الموسم.'],
        ['Fard', 'فرض', 'Dark dates that keep well for months.', 'تمر داكن يُحفظ جيدًا لشهور.'],
        ['Barhi', 'برحي', 'Eaten yellow and crunchy, or soft once ripe.', 'يؤكل أصفر مقرمشًا، أو طريًا بعد أن ينضج.'],
        ['Dabbas', 'دباس', 'A common Emirati palm with a generous harvest.', 'صنف إماراتي منتشر بإنتاج وفير.'],
    ];

    public function run(): void
    {
        foreach (self::FARMS as $index => [$slug, $en, $ar, $area, $boundary]) {
            $farm = Farm::updateOrCreate(['slug' => $slug], [
                'name_en' => $en,
                'name_ar' => $ar,
                'story_en' => 'A family farm in the Liwa oasis, at the edge of the Empty Quarter. The real family, their story and their photos come after our farm visit.',
                'story_ar' => 'مزرعة عائلية في واحة ليوا على حافة الربع الخالي. العائلة الحقيقية وقصتها وصورها تأتي بعد زيارتنا للمزرعة.',
                'location' => "{$area}, Liwa, Al Dhafra, Abu Dhabi",
                'lat' => round(array_sum(array_column($boundary, 0)) / count($boundary), 7),
                'lng' => round(array_sum(array_column($boundary, 1)) / count($boundary), 7),
                'boundary' => $boundary,
                'payment_link' => null,
                'is_sample' => true,
            ]);

            // Real palms come from the satellite scan (php artisan palms:scan).
            // Tests have no network, so they get a stand-in grid instead.
            if (app()->runningUnitTests()) {
                $this->testPalms($farm, $index === 0);
            }
            $this->plan($farm);
        }

        $first = Farm::firstWhere('slug', 'sample-farm');
        if (! $first->updates()->exists()) {
            PalmUpdate::create([
                'farm_id' => $first->id,
                'text_en' => 'Sample update: the palms were watered this morning before the heat.',
                'text_ar' => 'تحديث تجريبي: سُقيت النخيل صباح اليوم قبل الحر.',
            ]);
        }
    }

    /** 24 palms in a grid inside the boundary, for tests only. */
    private function testPalms(Farm $farm, bool $isFirst): void
    {
        for ($number = 1; $number <= 24; $number++) {
            [$en, $ar, $storyEn, $storyAr] = self::VARIETIES[($number - 1) % count(self::VARIETIES)];
            $row = intdiv($number - 1, 6);
            $col = ($number - 1) % 6;
            $code = sprintf('LW-%03d-%04d', $farm->id, $number);
            Palm::updateOrCreate(['code' => $code], [
                'farm_id' => $farm->id,
                'number' => $number,
                // The first farm keeps the slugs the tests use (khalas-1, lulu-2 ...).
                'slug' => $isFirst ? strtolower($en).'-'.$number : strtolower($code),
                'variety_en' => $en,
                'variety_ar' => $ar,
                'story_en' => $storyEn,
                'story_ar' => $storyAr,
                'lat' => round($farm->lat + (1.5 - $row) * 0.00008, 7),
                'lng' => round($farm->lng + ($col - 2.5) * 0.00008, 7),
                'crown_m' => 7,
            ]);
        }
    }

    private function plan(Farm $farm): void
    {
        $farm->plans()->updateOrCreate(['name_en' => 'Sample plan: one season'], [
            'name_ar' => 'خطة تجريبية: موسم واحد',
            'description_en' => 'One season with the palm, its dates and the July harvest invitation.',
            'description_ar' => 'موسم كامل مع النخلة وتمرها ودعوة لحصاد يوليو.',
            'price_aed' => 100,
            'dates_kg' => 5,
            'active' => true,
        ]);
    }
}
