<?php

namespace Tests\Feature;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\Palm;
use App\Models\PalmUpdate;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SampleFarmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** "My farm": the full map, the palm list and every action in a palm's card. */
class FarmMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([SampleFarmSeeder::class, DemoSeeder::class]);
    }

    private function user(string $who): User
    {
        return User::firstWhere('email', "{$who}@example.test");
    }

    private function palm(int $number, string $farm = 'sample-farm'): Palm
    {
        return Farm::firstWhere('slug', $farm)->palms()->where('number', $number)->first();
    }

    private function card(Palm $palm, string $locale = 'en'): string
    {
        return "/{$locale}/dashboard/farm/palms/{$palm->slug}";
    }

    public function test_the_page_is_a_map_with_every_palm_in_the_list(): void
    {
        $farm = Farm::firstWhere('slug', 'sample-farm');
        $response = $this->actingAs($this->user('owner'))->get('/en/dashboard/farm')->assertOk()
            ->assertSee('data-farm-map', false)->assertSee('data-mode="farm"', false)->assertSee('Edit farm');
        $this->assertSame($farm->palms()->count(), substr_count($response->getContent(), 'data-palm-row'));
        // The adopter's name is in the list, to search by it.
        $response->assertSee('Adopter (demo)');

        $this->get('/ar/dashboard/farm')->assertOk()->assertSee('الرقم أو الرمز أو الصنف أو المتبنّي')->assertSee('العودة إلى القائمة');
    }

    public function test_a_palm_card_shows_its_adoption_chat_updates_and_qr_code(): void
    {
        $palm = $this->palm(8); // adopted by the demo adopter
        $this->actingAs($this->user('owner'))->get($this->card($palm))->assertOk()
            ->assertSee('data-palm-card-body', false)->assertSee('Adopter (demo)')
            ->assertSee('Chat with the adopter')->assertSee('data:image/svg+xml;base64', false)
            ->assertSee('Harvest time'); // the status menu
        $this->get($this->card($palm, 'ar'))->assertOk()->assertSee('المحادثة مع المتبنّي')->assertSee('رمز QR');

        // Only the farm's owner (and the team) can open it.
        $this->actingAs($this->user('owner2'))->get($this->card($palm))->assertForbidden();
        $this->actingAs($this->user('adopter'))->get($this->card($palm))->assertForbidden();
        $this->actingAs($this->user('keeper'))->get($this->card($palm))->assertForbidden();
        $this->actingAs($this->user('admin'))->get($this->card($palm))->assertOk();
    }

    public function test_card_actions_answer_with_json_and_the_new_status(): void
    {
        $owner = $this->user('owner');
        $farm = Farm::firstWhere('slug', 'sample-farm');
        $palm = $this->palm(1);
        $this->actingAs($owner);

        // Status: JSON with the palm's new status, and refused moves as 422 JSON.
        $this->postJson("/en/dashboard/palms/{$palm->slug}/status", ['status' => 'harvest'])
            ->assertOk()->assertJsonPath('palm.s', 'harvest')->assertJsonPath('palm.id', $palm->id);
        $this->postJson("/en/dashboard/palms/{$palm->slug}/status", ['status' => 'adopted'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson("/en/dashboard/palms/{$palm->slug}/status", ['status' => 'available'])->assertOk();

        // Details: errors come back per field, a save as JSON.
        $form = ['farm_id' => $farm->id, 'number' => 1, 'variety_en' => 'Khalas', 'variety_ar' => 'خلاص', 'slug' => $palm->slug];
        $this->postJson("/en/dashboard/palms/{$palm->slug}", ['_method' => 'PUT', ...$form, 'variety_en' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('variety_en');
        $this->postJson("/en/dashboard/palms/{$palm->slug}", ['_method' => 'PUT', ...$form, 'number' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('number');
        $this->postJson("/en/dashboard/palms/{$palm->slug}", ['_method' => 'PUT', ...$form, 'keeper_name' => 'Saeed'])
            ->assertOk()->assertJsonPath('palm.s', 'available');
        $this->assertSame('Saeed', $palm->fresh()->keeper_name);

        // A request: confirm with the amount, then the palm is adopted.
        $plan = Plan::where('farm_id', $farm->id)->first();
        $adoption = Adoption::create(['palm_id' => $palm->id, 'plan_id' => $plan->id, 'visitor_name' => 'Mariam Ali',
            'visitor_phone' => '0501234567', 'payment_method' => 'cash', 'amount_aed' => 100]);
        $palm->update(['status' => PalmStatus::Reserved]);
        $this->get($this->card($palm))->assertSee('Mariam Ali')->assertSee('Confirm payment')->assertSee('data-confirm', false);
        $this->postJson("/en/dashboard/adoptions/{$adoption->public_token}/confirm", ['amount_aed' => 120])
            ->assertOk()->assertJsonPath('palm.s', 'adopted');
        $this->assertSame(PaymentStatus::Confirmed, $adoption->fresh()->payment_status);
        $this->assertSame('120.00', $adoption->fresh()->amount_aed);

        // Cancel: the palm is free again.
        $this->postJson("/en/dashboard/adoptions/{$adoption->public_token}/cancel")->assertOk()->assertJsonPath('palm.s', 'available');
    }

    public function test_an_update_posted_from_the_card_shows_in_it_and_can_be_deleted(): void
    {
        Storage::fake('public');
        $palm = $this->palm(5);
        $this->actingAs($this->user('owner'));

        $this->postJson('/en/dashboard/updates', ['farm_id' => $palm->farm_id, 'palm_number' => 5])
            ->assertUnprocessable()->assertJsonValidationErrors('text_ar');
        $this->postJson('/en/dashboard/updates', ['farm_id' => $palm->farm_id, 'palm_number' => 5, 'text_en' => 'Pollinated today',
            'photo' => UploadedFile::fake()->image('palm.jpg', 1200, 900)])->assertOk()->assertJsonPath('palm.id', $palm->id);

        $update = PalmUpdate::where('palm_id', $palm->id)->sole();
        $this->get($this->card($palm))->assertSee('Pollinated today');
        $this->deleteJson("/en/dashboard/updates/{$update->id}")->assertOk();
        $this->assertModelMissing($update);
    }
}
