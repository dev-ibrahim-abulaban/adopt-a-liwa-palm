<?php

namespace Database\Seeders;

use App\Enums\PalmStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\Message;
use App\Models\Palm;
use App\Models\PalmUpdate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Local demo only: three sign-in accounts (super admin, farm owner,
 * adopter), a keeper, sample adoptions spread over the farms so the map
 * has every colour, and a conversation between the owner and the adopter.
 * All demo accounts use the password "password". Never run in production.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        mt_srand(2026);

        $admin = $this->user('admin@example.test', 'Super admin (demo)', UserRole::Team);
        $owner = $this->user('owner@example.test', 'Farm owner (demo)', UserRole::Family);
        $adopter = $this->user('adopter@example.test', 'Adopter (demo)', UserRole::Adopter);
        $keeper = $this->user('keeper@example.test', 'Palm keeper (demo)', UserRole::Keeper);

        $farms = Farm::orderBy('id')->get();
        $farms->first()->update(['owner_id' => $owner->id]);
        $farms->skip(1)->values()->each(function (Farm $farm, int $i) {
            $n = $i + 2;
            $farm->update(['owner_id' => $this->user("owner{$n}@example.test", "Sample owner {$n}", UserRole::Family, Str::random(32))->id]);
        });

        if (Adoption::exists()) {
            return;
        }

        $first = $farms->first();
        $second = $farms->get(1);

        // The demo adopter's palms: one at harvest time, one growing, one on another farm.
        $this->adopt($first->palms()->where('number', 12)->first(), $adopter, PalmStatus::Harvest, 21);
        $this->adopt($first->palms()->where('number', 8)->first(), $adopter, PalmStatus::Adopted, 19);
        $this->adopt($second->palms()->where('number', 3)->first(), $adopter, PalmStatus::Adopted, 6);

        // Sample visitors without accounts, so every farm shows each status.
        $visitor = 0;
        Palm::with('farm')->where('status', PalmStatus::Available)->orderBy('id')->get()
            ->each(function (Palm $palm) use (&$visitor) {
                // Palms 1 to 6 on the first farm stay free for the adoption demo.
                if ($palm->farm->slug === 'sample-farm' && $palm->number <= 6) {
                    return;
                }
                $roll = mt_rand(1, 100);
                $status = match (true) {
                    $roll <= 38 => PalmStatus::Adopted,
                    $roll <= 48 => PalmStatus::Harvest,
                    $roll <= 56 => PalmStatus::Reserved,
                    default => null,
                };
                if ($status) {
                    $this->adopt($palm, null, $status, mt_rand(1, 25), 'Sample visitor '.(++$visitor));
                }
            });

        $this->conversation($first, $owner, $adopter, palmNumber: 12);
        $this->conversation($second, $second->owner, $adopter, palmNumber: 3, short: true);

        PalmUpdate::create([
            'farm_id' => $first->id,
            'palm_id' => $first->palms()->where('number', 12)->value('id'),
            'author_id' => $keeper->id,
            'text_en' => 'Sample update: the bunches on Palm 12 turned yellow. Picking starts on Saturday.',
            'text_ar' => 'تحديث تجريبي: اصفرّت عذوق النخلة ١٢. يبدأ الجني يوم السبت.',
        ]);
        PalmUpdate::create([
            'farm_id' => $first->id,
            'palm_id' => $first->palms()->where('number', 8)->value('id'),
            'author_id' => $keeper->id,
            'text_en' => 'Sample update: the keeper watered Palm 8 and tied up its bunches.',
            'text_ar' => 'تحديث تجريبي: سقى الراعي النخلة ٨ وربط عذوقها.',
        ]);
    }

    private function user(string $email, string $name, UserRole $role, string $password = self::PASSWORD): User
    {
        return User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $password,
            'role' => $role,
        ]);
    }

    private function adopt(Palm $palm, ?User $adopter, PalmStatus $status, int $daysAgo, ?string $visitor = null): void
    {
        $plan = $palm->farm->plans()->first();
        $paid = $status !== PalmStatus::Reserved;
        $when = now()->subDays($daysAgo);

        $adoption = new Adoption([
            'palm_id' => $palm->id,
            'plan_id' => $plan->id,
            'adopter_id' => $adopter?->id,
            'visitor_name' => $adopter?->name ?? $visitor,
            'visitor_email' => $adopter?->email,
            'visitor_phone' => $adopter ? null : '+97150000'.str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT),
            'payment_method' => mt_rand(0, 1) ? PaymentMethod::Link : PaymentMethod::Cash,
            'payment_status' => $paid ? PaymentStatus::Confirmed : PaymentStatus::Pending,
            'amount_aed' => $plan->price_aed,
            'confirmed_at' => $paid ? $when->copy()->addHours(3) : null,
            'confirmed_by' => $paid ? $palm->farm->owner_id : null,
        ]);
        $adoption->created_at = $when;
        $adoption->save();

        $palm->update(['status' => $status]);
    }

    private function conversation(Farm $farm, User $owner, User $adopter, int $palmNumber, bool $short = false): void
    {
        $palm = $farm->palms()->where('number', $palmNumber)->first();
        $lines = $short
            ? [
                [$owner, 'Welcome! Your palm is doing well. The keeper sends photos every week.', 180],
                [$adopter, 'Thank you! Looking forward to the harvest.', 175],
            ]
            : [
                [$owner, 'Welcome to the farm! I am the owner. Ask me anything about your palms.', 2800],
                [$adopter, 'Thank you! How is Palm 12 doing?', 2790],
                [$owner, 'It is healthy. We pollinated it last week.', 2700],
                [$adopter, 'Salam! Are the dates turning yellow yet?', 95],
                [$owner, 'Yes, the first bunches are turning yellow (Bisr). The keeper sent a photo in the updates.', 70],
                ['status', PalmStatus::Harvest->value, 60],
                [$owner, 'Picking starts on Saturday. We expect about 40 kg from Palm 12.', 58],
                [$adopter, 'Amazing! Can I come to the harvest?', 40],
            ];

        foreach ($lines as [$from, $body, $minutesAgo]) {
            $isStatus = $from === 'status';
            $message = new Message([
                'farm_id' => $farm->id,
                'adopter_id' => $adopter->id,
                'sender_id' => $isStatus ? $owner->id : $from->id,
                'palm_id' => $palm?->id,
                'kind' => $isStatus ? Message::KIND_STATUS : Message::KIND_TEXT,
                'body' => $body,
                'read_at' => $minutesAgo > 45 ? now() : null,
            ]);
            $message->created_at = now()->subMinutes($minutesAgo);
            $message->save();
        }
    }
}
