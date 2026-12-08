<?php

namespace Database\Seeders;

use App\Models\Farm;
use App\Models\Palm;
use App\Models\PalmUpdate;
use Illuminate\Database\Seeder;

/**
 * Sample content until the partner family's real palms arrive. Nothing here
 * describes a real farm or family, and every page shows a "Sample" label
 * while farms.is_sample is true.
 */
class SampleFarmSeeder extends Seeder
{
    public function run(): void
    {
        $farm = Farm::updateOrCreate(['slug' => 'sample-farm'], [
            'name_en' => 'Sample family farm, Liwa',
            'name_ar' => 'مزرعة عائلية تجريبية، ليوا',
            'story_en' => 'A family farm in the Liwa oasis, at the edge of the Empty Quarter. The real family, their story and their photos come after our farm visit.',
            'story_ar' => 'مزرعة عائلية في واحة ليوا على حافة الربع الخالي. العائلة الحقيقية وقصتها وصورها تأتي بعد زيارتنا للمزرعة.',
            'location' => 'Liwa, Al Dhafra, Abu Dhabi',
            'payment_link' => null,
            'is_sample' => true,
        ]);

        $palms = [
            ['khalas-1', 1, 'Khalas', 'خلاص', 'Soft golden dates with a caramel taste, among the best-known in the UAE.', 'تمر ذهبي طري بطعم الكراميل، من أشهر الأصناف في الإمارات.'],
            ['lulu-2', 2, 'Lulu', 'لولو', 'Small, round and very sweet.', 'تمر صغير مدوّر وحلو جدًا.'],
            ['khenaizi-3', 3, 'Khenaizi', 'خنيزي', 'Dark red dates that ripen early in the season.', 'تمر أحمر داكن ينضج مبكرًا في الموسم.'],
            ['fard-4', 4, 'Fard', 'فرض', 'Dark dates that keep well for months.', 'تمر داكن يُحفظ جيدًا لشهور.'],
            ['barhi-5', 5, 'Barhi', 'برحي', 'Eaten yellow and crunchy, or soft once ripe.', 'يؤكل أصفر مقرمشًا، أو طريًا بعد أن ينضج.'],
            ['dabbas-6', 6, 'Dabbas', 'دباس', 'A common Emirati palm with a generous harvest.', 'صنف إماراتي منتشر بإنتاج وفير.'],
        ];

        foreach ($palms as [$slug, $number, $en, $ar, $storyEn, $storyAr]) {
            Palm::updateOrCreate(['slug' => $slug], [
                'farm_id' => $farm->id,
                'number' => $number,
                'variety_en' => $en,
                'variety_ar' => $ar,
                'story_en' => $storyEn,
                'story_ar' => $storyAr,
            ]);
        }

        $farm->plans()->updateOrCreate(['name_en' => 'Sample plan: one season'], [
            'name_ar' => 'خطة تجريبية: موسم واحد',
            'description_en' => 'One season with the palm, its dates and the July harvest invitation.',
            'description_ar' => 'موسم كامل مع النخلة وتمرها ودعوة لحصاد يوليو.',
            'price_aed' => 100,
            'dates_kg' => 5,
            'active' => true,
        ]);

        if (! $farm->updates()->exists()) {
            PalmUpdate::create([
                'farm_id' => $farm->id,
                'text_en' => 'Sample update: the palms were watered this morning before the heat.',
                'text_ar' => 'تحديث تجريبي: سُقيت النخيل صباح اليوم قبل الحر.',
            ]);
        }
    }
}
