<?php

namespace Tests\Feature;

use App\Actions\CancelAdoption;
use App\Actions\ConfirmPayment;
use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Models\Adoption;
use App\Models\HarvestSignup;
use App\Models\Palm;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\SampleFarmSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdoptionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(SampleFarmSeeder::class);
    }

    private function request(array $overrides = []): array
    {
        return [
            'plan_id' => Plan::first()->id,
            'visitor_phone' => '+971500000000',
            'payment_method' => 'cash',
            ...$overrides,
        ];
    }

    /** Adopting needs an adopter account. */
    private function adopter(string $name = 'Mariam Al Mansoori'): User
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'adopter']);
        $this->actingAs($user);

        return $user;
    }

    public function test_pages_render_in_english_and_arabic(): void
    {
        $this->get('/')->assertRedirect('/en');
        $this->get('/en')->assertOk()->assertSee('Adopt a Liwa Palm')->assertSee('Khalas');
        $this->get('/ar')->assertOk()->assertSee('dir="rtl"', false);
        $this->get('/ar/about')->assertOk()->assertSee('خلاص');
        $this->get('/en/palms/khalas-1')->assertOk()->assertSee('Create an account')->assertDontSee('Send adoption request');
        $this->adopter();
        $this->get('/en/palms/khalas-1')->assertOk()->assertSee('Send adoption request')->assertSee('LW-001-0001');
        $this->get('/ar/palms/khalas-1')->assertOk()->assertSee('أرسل طلب التبنّي');
        $this->get('/fr')->assertNotFound();
        $this->get('/en/palms/missing')->assertNotFound();
    }

    public function test_guests_must_sign_in_to_adopt(): void
    {
        $this->post('/en/palms/khalas-1/adopt', $this->request())->assertRedirect('/en/login');
        $this->actingAs(User::factory()->create(['role' => 'family']))
            ->post('/en/palms/khalas-1/adopt', $this->request())->assertForbidden();
        $this->assertSame(0, Adoption::count());
    }

    public function test_an_adopter_reserves_a_palm(): void
    {
        $adopter = $this->adopter();
        $response = $this->post('/en/palms/khalas-1/adopt', $this->request());

        $adoption = Adoption::sole();
        $response->assertRedirect("/en/adoptions/{$adoption->public_token}");
        $this->assertSame(PaymentStatus::Pending, $adoption->payment_status);
        $this->assertSame(PalmStatus::Reserved, $adoption->palm->status);
        $this->assertEquals(Plan::first()->price_aed, $adoption->amount_aed);
        $this->assertSame($adopter->id, $adoption->adopter_id);
        $this->assertSame($adopter->email, $adoption->visitor_email);

        $this->get("/en/adoptions/{$adoption->public_token}")
            ->assertOk()->assertSee('Your palm is reserved')->assertSee('Mariam')->assertDontSee('+971500000000');
    }

    public function test_a_reserved_palm_cannot_be_requested_twice(): void
    {
        $this->adopter();
        $this->post('/en/palms/khalas-1/adopt', $this->request());
        $this->adopter('Second adopter');
        $this->from('/en/palms/khalas-1')
            ->post('/en/palms/khalas-1/adopt', $this->request())
            ->assertSessionHasErrors('palm');

        $this->assertSame(1, Adoption::count());
    }

    public function test_the_database_refuses_a_second_live_adoption(): void
    {
        $palm = Palm::firstWhere('slug', 'khalas-1');
        $row = ['palm_id' => $palm->id, 'plan_id' => Plan::first()->id, 'visitor_name' => 'A', 'payment_method' => 'cash'];
        Adoption::create($row);

        $this->expectException(UniqueConstraintViolationException::class);
        Adoption::create($row);
    }

    public function test_the_request_needs_a_valid_payment_method(): void
    {
        $this->adopter();
        $this->post('/en/palms/lulu-2/adopt', $this->request(['payment_method' => 'card']))
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Adoption::count());
        $this->assertSame(PalmStatus::Available, Palm::firstWhere('slug', 'lulu-2')->status);
    }

    public function test_an_inactive_plan_is_refused(): void
    {
        $this->adopter();
        Plan::query()->update(['active' => false]);

        $this->post('/en/palms/lulu-2/adopt', $this->request())->assertSessionHasErrors('plan_id');
        $this->assertSame(PalmStatus::Available, Palm::firstWhere('slug', 'lulu-2')->status);
    }

    public function test_confirmed_payment_shows_the_certificate_with_first_name_only(): void
    {
        $this->adopter();
        $this->post('/ar/palms/khalas-1/adopt', $this->request());
        $adoption = Adoption::sole();
        $family = User::factory()->create(['role' => 'family']);

        (new ConfirmPayment)($adoption, 100, $family);

        $this->assertSame(PalmStatus::Adopted, $adoption->palm->fresh()->status);
        $this->get("/en/adoptions/{$adoption->public_token}")
            ->assertOk()->assertSee('Certificate of adoption')->assertSee('Mariam')->assertDontSee('Al Mansoori');
        $this->get("/ar/adoptions/{$adoption->public_token}")->assertOk()->assertSee('شهادة تبنّي');
    }

    public function test_cancelling_frees_the_palm(): void
    {
        $this->adopter();
        $this->post('/en/palms/khalas-1/adopt', $this->request());
        (new CancelAdoption)(Adoption::sole());

        $this->assertSame(PalmStatus::Available, Palm::firstWhere('slug', 'khalas-1')->status);
        $this->post('/en/palms/khalas-1/adopt', $this->request())->assertRedirect();
        $this->assertSame(2, Adoption::count());
    }

    public function test_unknown_tokens_are_not_found(): void
    {
        $this->get('/en/adoptions/not-a-real-token')->assertNotFound();
    }

    public function test_harvest_signup_links_to_the_adoption(): void
    {
        $this->adopter();
        $this->post('/en/palms/khalas-1/adopt', $this->request());
        $adoption = Adoption::sole();

        $this->post('/en/harvest', ['name' => 'Mariam', 'phone' => '+971500000000', 'guests' => 3, 'adoption' => $adoption->public_token])
            ->assertSessionHas('harvest_ok');
        $this->assertSame($adoption->id, HarvestSignup::sole()->adoption_id);

        $this->post('/en/harvest', ['name' => 'Bot', 'phone' => '1', 'guests' => 1, 'website' => 'spam'])
            ->assertSessionHasErrors('website');
    }
}
