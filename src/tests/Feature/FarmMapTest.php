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
use App\Support\DashNav;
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

    public function test_the_owner_gives_a_palm_to_an_adopter_account_who_then_sees_it(): void
    {
        $farm = Farm::firstWhere('slug', 'sample-farm');
        $plan = Plan::active()->where('farm_id', $farm->id)->first();
        $adopter = $this->user('adopter');
        $palm = $this->palm(3);
        $this->assertSame(PalmStatus::Available, $palm->status);
        $this->actingAs($this->user('owner'));

        // The card offers it, and the adopter search finds accounts by name, email or phone (adopters only).
        $this->get($this->card($palm))->assertSee('Give this palm to someone');
        $this->getJson('/en/dashboard/farm/adopters?q=adopter@')->assertOk()->assertJsonPath('people.0.id', $adopter->id);
        $this->assertSame([], $this->getJson('/en/dashboard/farm/adopters?q=owner')->json('people'));

        $this->postJson("/en/dashboard/farm/palms/{$palm->slug}/adopt", [
            'adopter_id' => $adopter->id, 'plan_id' => $plan->id, 'amount_aed' => 150, 'payment_method' => 'cash', 'paid' => '1',
        ])->assertOk()->assertJsonPath('palm.s', 'adopted');

        $adoption = Adoption::where('palm_id', $palm->id)->sole();
        $this->assertSame($adopter->id, $adoption->adopter_id);
        $this->assertSame(PaymentStatus::Confirmed, $adoption->payment_status);
        $this->assertSame('150.00', $adoption->amount_aed);
        $this->assertSame($adopter->email, $adoption->visitor_email);

        // One live adoption per palm: it cannot be given again.
        $this->postJson("/en/dashboard/farm/palms/{$palm->slug}/adopt", [
            'visitor_name' => 'Someone else', 'visitor_phone' => '0500000000', 'plan_id' => $plan->id, 'amount_aed' => 100, 'payment_method' => 'cash',
        ])->assertUnprocessable()->assertJsonValidationErrors('palm');

        // The adopter sees the palm on their dashboard and can talk with the farm.
        $this->actingAs($adopter)->get('/en/dashboard/my-palms')->assertOk()->assertSee($palm->code);
        $this->postJson("/en/dashboard/chat/{$farm->id}/{$adopter->id}", ['body' => 'Thank you'])->assertCreated();
    }

    public function test_a_new_person_without_payment_holds_the_palm_until_it_is_confirmed(): void
    {
        $farm = Farm::firstWhere('slug', 'sample-farm');
        $plan = Plan::active()->where('farm_id', $farm->id)->first();
        $palm = $this->palm(4);
        $url = "/en/dashboard/farm/palms/{$palm->slug}/adopt";
        $base = ['plan_id' => $plan->id, 'amount_aed' => 100, 'payment_method' => 'cash', 'paid' => '0'];
        $this->actingAs($this->user('owner'));

        $this->postJson($url, $base)->assertUnprocessable()->assertJsonValidationErrors('visitor_name');
        $this->postJson($url, [...$base, 'visitor_name' => 'Mariam'])->assertUnprocessable()->assertJsonValidationErrors('visitor_phone');
        $this->postJson($url, [...$base, 'adopter_id' => $this->user('owner2')->id])->assertUnprocessable()->assertJsonValidationErrors('adopter_id');

        $this->postJson($url, [...$base, 'visitor_name' => 'Mariam Ali', 'visitor_phone' => '0501112222'])
            ->assertOk()->assertJsonPath('palm.s', 'reserved');
        $adoption = Adoption::where('palm_id', $palm->id)->sole();
        $this->assertNull($adoption->adopter_id);
        $this->assertSame(PaymentStatus::Pending, $adoption->payment_status);

        // Another owner, an adopter and a keeper cannot give palms.
        $this->actingAs($this->user('owner2'))->postJson("/en/dashboard/farm/palms/{$this->palm(5)->slug}/adopt", [...$base, 'visitor_name' => 'X', 'visitor_phone' => '1'])->assertForbidden();
        $this->actingAs($this->user('adopter'))->getJson('/en/dashboard/farm/adopters?q=ad')->assertForbidden();
        $this->actingAs($this->user('keeper'))->getJson('/en/dashboard/farm/adopters?q=ad')->assertForbidden();
    }

    public function test_the_team_opens_any_farm_on_the_map(): void
    {
        $farm2 = Farm::firstWhere('slug', 'sample-farm-2');
        $this->actingAs($this->user('admin'))->get('/en/dashboard/farms')->assertSee('Palms on the map');
        $this->get("/en/dashboard/farm?farm={$farm2->id}")->assertOk()->assertSee('data-farm-map', false)->assertSee($farm2->name_en);
        $this->get($this->card($this->palm(3, 'sample-farm-2')))->assertOk();
    }

    public function test_keeper_updates_reach_the_adopter_and_messages_count_as_unread(): void
    {
        $farm = Farm::firstWhere('slug', 'sample-farm');
        $adopter = $this->user('adopter');
        $palm = $this->palm(8); // the demo adopter's palm
        $keeper = $this->user('keeper');

        $this->actingAs($keeper)->post('/en/dashboard/updates', ['farm_id' => $farm->id, 'palm_number' => 8, 'text_en' => 'Bunches tied today'])
            ->assertRedirect('/en/dashboard/updates');
        $update = PalmUpdate::where('text_en', 'Bunches tied today')->sole();
        $this->put("/en/dashboard/updates/{$update->id}", ['farm_id' => $farm->id, 'palm_number' => 8, 'text_en' => 'Bunches tied and covered'])
            ->assertRedirect('/en/dashboard/updates');
        $this->assertSame('Bunches tied and covered', $update->fresh()->text_en);

        $this->actingAs($adopter)->get('/en/dashboard/my-palms')->assertSee('Bunches tied and covered');
        $this->get('/en/palms/'.$palm->slug)->assertSee('Bunches tied and covered');
        $this->actingAs($this->user('owner'))->get($this->card($palm))->assertSee('Bunches tied and covered');

        // A message from the owner shows as unread for the adopter until they open it.
        $this->postJson("/en/dashboard/chat/{$farm->id}/{$adopter->id}", ['body' => 'Harvest on Saturday'])->assertCreated();
        $badge = fn () => collect(DashNav::items($adopter->fresh(), DashNav::counts($adopter->fresh())))
            ->firstWhere(1, __('site.dash.nav.messages'))[2];
        $this->assertGreaterThanOrEqual(1, $badge());
        $this->actingAs($adopter)->get('/en/dashboard/messages')->assertOk()->assertSee('Harvest on Saturday');
        $this->assertNull($badge());
    }
}
