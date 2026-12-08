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
    /** slug, English name, Arabic name, area, lat, lng */
    public const FARMS = [
        ['sample-farm', 'Sample family farm, Liwa', 'مزرعة عائلية تجريبية، ليوا', "Mezaira'a", 23.1412, 53.7868],
        ['sample-farm-2', 'Sample farm 2', 'مزرعة تجريبية ٢', "Mezaira'a east", 23.1301, 53.8302],
        ['sample-farm-3', 'Sample farm 3', 'مزرعة تجريبية ٣', 'Mezaira\'a west', 23.1268, 53.7354],
        ['sample-farm-4', 'Sample farm 4', 'مزرعة تجريبية ٤', 'East Liwa', 23.1036, 53.8957],
        ['sample-farm-5', 'Sample farm 5', 'مزرعة تجريبية ٥', 'West Liwa', 23.0955, 53.6617],
        ['sample-farm-6', 'Sample farm 6', 'مزرعة تجريبية ٦', 'East Liwa', 23.0688, 53.9640],
        ['sample-farm-7', 'Sample farm 7', 'مزرعة تجريبية ٧', 'West Liwa', 23.0602, 53.5905],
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

    public const ROWS = 4;

    public const COLS = 6;

    public function run(): void
    {
        foreach (self::FARMS as $index => [$slug, $en, $ar, $area, $lat, $lng]) {
            $farm = Farm::updateOrCreate(['slug' => $slug], [
                'name_en' => $en,
                'name_ar' => $ar,
                'story_en' => 'A family farm in the Liwa oasis, at the edge of the Empty Quarter. The real family, their story and their photos come after our farm visit.',
                'story_ar' => 'مزرعة عائلية في واحة ليوا على حافة الربع الخالي. العائلة الحقيقية وقصتها وصورها تأتي بعد زيارتنا للمزرعة.',
                'location' => "{$area}, Liwa, Al Dhafra, Abu Dhabi",
                'lat' => $lat,
                'lng' => $lng,
                'payment_link' => null,
                'is_sample' => true,
            ]);

            $this->palms($farm, $index === 0);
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

    /** A grid of palms around the farm's point, about 20 m apart. */
    private function palms(Farm $farm, bool $isFirst): void
    {
        $number = 0;
        for ($row = 0; $row < self::ROWS; $row++) {
            for ($col = 0; $col < self::COLS; $col++) {
                $number++;
                [$en, $ar, $storyEn, $storyAr] = self::VARIETIES[($number - 1) % count(self::VARIETIES)];
                // The first farm keeps the slugs printed on its QR codes (khalas-1, lulu-2 ...).
                $slug = $isFirst ? strtolower($en).'-'.$number : "{$farm->slug}-{$number}";

                Palm::updateOrCreate(['slug' => $slug], [
                    'farm_id' => $farm->id,
                    'number' => $number,
                    'variety_en' => $en,
                    'variety_ar' => $ar,
                    'story_en' => $storyEn,
                    'story_ar' => $storyAr,
                    'lat' => round($farm->lat + (1.5 - $row) * 0.00018, 7),
                    'lng' => round($farm->lng + ($col - 2.5) * 0.0002, 7),
                ]);
            }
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
