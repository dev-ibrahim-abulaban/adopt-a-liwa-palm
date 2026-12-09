<?php

namespace Tests\Feature;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\Message;
use App\Models\Palm;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SampleFarmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    private function farm(): Farm
    {
        return Farm::firstWhere('slug', 'sample-farm');
    }

    private function palm(int $number, string $farm = 'sample-farm'): Palm
    {
        return Farm::firstWhere('slug', $farm)->palms()->where('number', $number)->first();
    }

    public function test_home_is_a_map_of_every_palm_with_a_dashboard_button(): void
    {
        $response = $this->get('/en')->assertOk()->assertSee('id="liwa-map"', false)->assertSee('Dashboard');
        // The page carries the farms; the map loads the palms in view from the palms endpoint.
        $this->assertSame(Farm::count(), substr_count($response->getContent(), '"lat":'));
        $this->assertSame(Palm::count(), count($this->getJson('/en/map/palms?bbox=23.05,53.55,23.24,53.74')->json('palms'))
            + count($this->getJson('/en/map/palms?bbox=23.05,53.74,23.24,53.93')->json('palms'))
            + count($this->getJson('/en/map/palms?bbox=23.05,53.93,23.24,54.12')->json('palms')));
        $this->get('/ar')->assertOk()->assertSee('لوحة التحكم')->assertSee('وقت الحصاد');
        // The home page is only the map; the rest lives behind the "How it works" button.
        $this->get('/en')->assertSee('/en/about')->assertDontSee('Come back for the July harvest');
        $this->get('/en/about')->assertOk()->assertSee('How it works')->assertSee('Come back for the July harvest');
        $this->get('/ar/about')->assertOk()->assertSee('كيف يعمل');
    }

    public function test_guests_are_sent_to_sign_in_and_each_role_gets_its_dashboard(): void
    {
        $this->get('/en/dashboard')->assertRedirect('/en/login');
        $this->get('/ar/login')->assertOk()->assertSee('ادخل إلى لوحة التحكم');

        $this->post('/en/login', ['email' => 'admin@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/en/login', ['email' => 'admin@example.test', 'password' => DemoSeeder::PASSWORD])->assertRedirect('/en/dashboard');

        // Each part of the dashboard is its own screen.
        $this->get('/en/dashboard')->assertOk()->assertSee('Every farm, owner, palm and adopter')->assertSee('/en/dashboard/requests')->assertDontSee('owner2@example.test');
        $this->get('/en/dashboard/farms')->assertOk()->assertSee('Sample farm 7')->assertDontSee('owner2@example.test');
        $this->get('/en/dashboard/people')->assertOk()->assertSee('owner2@example.test')->assertDontSee('Sample farm 7');
        $this->get('/en/dashboard/map')->assertOk()->assertSee('data-map', false);
        $this->get('/en/dashboard/adoptions')->assertOk();
        $this->get('/ar/dashboard/requests')->assertOk()->assertSee('طلبات');
        $this->get('/en/dashboard/claim')->assertNotFound();
        $this->get('/en/dashboard/nope')->assertNotFound();
        $this->post('/en/logout')->assertRedirect('/en');

        $this->actingAs($this->user('owner'))->get('/en/dashboard')->assertOk()
            ->assertSee('Sample family farm, Liwa')->assertDontSee('Sample farm 7');
        $this->get('/en/dashboard/adoptions')->assertOk()->assertSee('Confirm payment')->assertDontSee('Sample farm 7');
        $this->get('/en/dashboard/farm')->assertOk()->assertSee('data-farm-map', false)->assertSee('Number, code, variety or adopter');
        $this->get('/ar/dashboard/claim')->assertOk()->assertSee('name="proof"', false);
        $this->get('/en/dashboard/people')->assertForbidden();
        $this->actingAs($this->user('adopter'))->get('/ar/dashboard/my-palms')->assertOk()
            ->assertSee('نخيلي')->assertSee('وقت الحصاد');
        // Statistics are the adopter's main screen; "My palms" holds only the palm cards.
        $this->get('/en/dashboard/my-palms')->assertDontSee('Expected dates');
        $this->get('/en/dashboard')->assertOk()->assertSee('My statistics');
        $this->get('/en/dashboard/stats')->assertOk()->assertSee('My statistics')->assertSee('Expected dates')
            ->assertSee('Paid so far')->assertSee('Each adoption')->assertDontSee('Message the farm');
        $this->get('/ar/dashboard/stats')->assertOk()->assertSee('إحصائياتي');
        // The adopter's map: its title once, and a switch between their own palms and all of them.
        $this->get('/en/dashboard/map')->assertOk()->assertSee('data-map', false)
            ->assertSee('data-mine-toggle', false)->assertSee('My palms only')->assertSee('All palms');
        $this->assertSame(1, substr_count($this->get('/ar/dashboard/map')->getContent(), '>أين نخيلك<'));
        $this->get('/en/dashboard/requests')->assertNotFound();
        $this->actingAs($this->user('keeper'))->get('/en/dashboard')->assertRedirect('/en/dashboard/updates');
    }

    public function test_adopters_cannot_open_the_farm_screens_and_admin_is_gone(): void
    {
        $this->get('/admin')->assertNotFound();
        $this->actingAs($this->user('adopter'));
        foreach (['farms', 'palms', 'plans', 'adoptions', 'updates', 'harvest', 'people', 'qr-sheet'] as $screen) {
            $this->get("/en/dashboard/{$screen}")->assertForbidden();
        }
    }

    public function test_owner_moves_an_adopted_palm_to_harvest_and_the_adopter_is_told(): void
    {
        $owner = $this->user('owner');
        $palm = $this->palm(8);

        $this->actingAs($owner)->post("/en/dashboard/palms/{$palm->slug}/status", ['status' => 'harvest'])->assertSessionHas('status');

        $this->assertSame(PalmStatus::Harvest, $palm->fresh()->status);
        $message = Message::latest('id')->first();
        $this->assertSame(Message::KIND_STATUS, $message->kind);
        $this->assertSame($this->user('adopter')->id, $message->adopter_id);
        $this->assertStringContainsString('Harvest time', $message->toChat($owner)['body']);
    }

    public function test_status_follows_the_adoption(): void
    {
        $owner = $this->user('owner');

        // A paid palm cannot go back to available without cancelling.
        $this->actingAs($owner)->post('/en/dashboard/palms/'.$this->palm(8)->slug.'/status', ['status' => 'available'])
            ->assertSessionHasErrors('status');
        // A free palm cannot be marked adopted by hand.
        $this->post('/en/dashboard/palms/'.$this->palm(1)->slug.'/status', ['status' => 'adopted'])
            ->assertSessionHasErrors('status');
        $this->post('/en/dashboard/palms/'.$this->palm(1)->slug.'/status', ['status' => 'bogus'])
            ->assertSessionHasErrors('status');

        $this->assertSame(PalmStatus::Adopted, $this->palm(8)->status);
        $this->assertSame(PalmStatus::Available, $this->palm(1)->status);
    }

    public function test_owners_only_change_their_own_farm(): void
    {
        $this->actingAs($this->user('owner'))
            ->post('/en/dashboard/palms/'.$this->palm(3, 'sample-farm-2')->slug.'/status', ['status' => 'harvest'])
            ->assertForbidden();
        $this->actingAs($this->user('adopter'))
            ->post('/en/dashboard/palms/'.$this->palm(8)->slug.'/status', ['status' => 'harvest'])
            ->assertForbidden();
    }

    public function test_owner_confirms_and_cancels_payment_requests(): void
    {
        $owner = $this->user('owner');
        $farm = $this->farm();
        $plan = Plan::where('farm_id', $farm->id)->first();
        $make = fn (int $n) => Adoption::create([
            'palm_id' => $this->palm($n)->id, 'plan_id' => $plan->id, 'visitor_name' => 'Visitor', 'visitor_phone' => '1',
            'payment_method' => 'cash', 'amount_aed' => 100,
        ]);
        $first = $make(1);
        $this->palm(1)->update(['status' => PalmStatus::Reserved]);
        $second = $make(2);
        $this->palm(2)->update(['status' => PalmStatus::Reserved]);

        $this->actingAs($owner)->post("/en/dashboard/adoptions/{$first->public_token}/confirm")->assertSessionHas('status');
        $this->post("/en/dashboard/adoptions/{$second->public_token}/cancel")->assertSessionHas('status');

        $this->assertSame(PaymentStatus::Confirmed, $first->fresh()->payment_status);
        $this->assertSame(PalmStatus::Adopted, $this->palm(1)->status);
        $this->assertSame(PalmStatus::Available, $this->palm(2)->status);

        $this->actingAs($this->user('owner2'))->post("/en/dashboard/adoptions/{$first->public_token}/cancel")->assertForbidden();
    }

    public function test_owner_and_adopter_chat_and_nobody_else_can_read_it(): void
    {
        $farm = $this->farm();
        $adopter = $this->user('adopter');
        $url = "/en/dashboard/chat/{$farm->id}/{$adopter->id}";

        $sent = $this->actingAs($adopter)->postJson($url, ['body' => 'Hello from the adopter'])->assertCreated()->json('message');
        $this->assertTrue($sent['mine']);

        $this->actingAs($this->user('owner'))->getJson($url.'?after='.($sent['id'] - 1))->assertOk()
            ->assertJsonPath('messages.0.body', 'Hello from the adopter')->assertJsonPath('messages.0.mine', false);
        $this->assertNotNull(Message::find($sent['id'])->read_at);

        $this->actingAs($this->user('owner2'))->getJson($url)->assertForbidden();
        $this->actingAs($this->user('admin'))->postJson($url, ['body' => 'x'])->assertForbidden();
        $this->actingAs($adopter)->postJson($url, ['body' => ''])->assertUnprocessable();

        // No palm on that farm: no conversation.
        $this->actingAs($adopter)->getJson('/en/dashboard/chat/'.Farm::firstWhere('slug', 'sample-farm-7')->id.'/'.$adopter->id)->assertForbidden();
    }

    public function test_a_signed_in_adopter_who_adopts_sees_the_palm_on_their_dashboard(): void
    {
        $adopter = $this->user('adopter');
        $palm = $this->palm(5);

        $this->actingAs($adopter)->post("/en/palms/{$palm->slug}/adopt", [
            'plan_id' => Plan::where('farm_id', $palm->farm_id)->first()->id,
            'visitor_name' => $adopter->name,
            'visitor_email' => $adopter->email,
            'payment_method' => 'link',
        ])->assertRedirect();

        $this->assertSame($adopter->id, Adoption::latest('id')->first()->adopter_id);
        $this->get('/en/dashboard/my-palms')->assertOk()->assertSee('Palm 5')->assertSee('Waiting for payment');
    }
}
