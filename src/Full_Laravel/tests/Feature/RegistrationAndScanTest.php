<?php

namespace Tests\Feature;

use App\Actions\ScanFarm;
use App\Enums\UserRole;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\FarmRequest;
use App\Models\Palm;
use App\Models\User;
use App\Support\Satellite\TileSource;
use App\Support\Satellite\WebMercator;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SampleFarmSeeder;
use GdImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Unit\PalmDetectorTest;

class RegistrationAndScanTest extends TestCase
{
    use RefreshDatabase;

    /** A boundary of about 110 × 110 m on a Liwa farm. */
    private const BOUNDARY = [[23.1500, 53.6000], [23.1500, 53.6011], [23.1490, 53.6011], [23.1490, 53.6000]];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([SampleFarmSeeder::class, DemoSeeder::class]);

        // No internet in tests: the "satellite" is a drawn orchard, a crown every 16 px (about 9 m).
        $this->app->bind(TileSource::class, fn () => new class('', '') extends TileSource
        {
            public function mosaic(int $z, int $x0, int $y0, int $x1, int $y1): GdImage
            {
                $centres = [];
                for ($y = 8; $y < $y1 - $y0; $y += 16) {
                    for ($x = 8; $x < $x1 - $x0; $x += 16) {
                        $centres[] = [$x, $y];
                    }
                }

                return PalmDetectorTest::orchard($x1 - $x0, $y1 - $y0, $centres);
            }
        });
    }

    public function test_an_adopter_signs_up_and_goes_back_to_the_palm(): void
    {
        $this->get('/en/register')->assertOk()->assertSee('I want to adopt');
        $this->post('/en/register/adopter', [
            'name' => 'Sara Visitor', 'email' => 'sara@example.test', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
            'next' => '/en/palms/khalas-1#adopt',
        ])->assertRedirect('/en/palms/khalas-1#adopt');

        $this->assertAuthenticatedAs($user = User::firstWhere('email', 'sara@example.test'));
        $this->assertSame(UserRole::Adopter, $user->role);
        $this->get('/en/palms/khalas-1')->assertSee('Send adoption request');
        $this->assertFalse($user->canAccessPanel(filament()->getPanel('admin')));
    }

    public function test_sign_up_refuses_bad_input_and_outside_redirects(): void
    {
        $this->post('/en/register/adopter', ['name' => 'X', 'email' => 'admin@example.test', 'password' => 'short', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->post('/en/register/adopter', [
            'name' => 'Y', 'email' => 'y@example.test', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'next' => '//evil.example',
        ])->assertRedirect('/en/dashboard');
    }

    public function test_a_farm_owner_requests_the_admin_approves_and_the_scan_finds_the_palms(): void
    {
        $this->get('/en/register?as=owner')->assertOk()->assertSee('Outline your farm');
        $this->post('/en/register/owner', [
            'name' => 'Owner Request', 'email' => 'newowner@example.test', 'phone' => '+971500000001',
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
            'farm_name' => 'New palm farm', 'area' => 'Hamim', 'boundary' => json_encode(self::BOUNDARY),
        ])->assertRedirect()->assertSessionHas('owner_sent');

        $request = FarmRequest::sole();
        $this->assertSame(FarmRequest::PENDING, $request->status);
        $this->post('/en/login', ['email' => 'newowner@example.test', 'password' => 'long-enough-1'])->assertSessionHasErrors('email');

        $admin = User::firstWhere('email', 'admin@example.test');
        $this->actingAs($admin)->get('/en/dashboard')->assertSee('New palm farm')->assertSee('Approve and scan');
        $this->actingAs(User::firstWhere('email', 'owner@example.test'))
            ->post("/en/dashboard/farm-requests/{$request->id}/approve")->assertForbidden();

        $this->actingAs($admin)->post("/en/dashboard/farm-requests/{$request->id}/approve")->assertSessionHas('status');

        $farm = Farm::firstWhere('name_en', 'New palm farm');
        $this->assertSame(FarmRequest::APPROVED, $request->fresh()->status);
        $this->assertSame('newowner@example.test', $farm->owner->email);
        $this->assertNotNull($farm->scanned_at);
        // About 110 m / 9 m per palm on each side.
        $this->assertGreaterThan(100, $farm->palms()->count());
        $this->assertMatchesRegularExpression('/^LW-\d{3}-\d{4}$/', $farm->palms()->first()->code);
        foreach ($farm->palms as $palm) {
            $this->assertTrue(WebMercator::inside($palm->lat, $palm->lng, self::BOUNDARY));
        }

        $this->post('/en/logout');
        $this->post('/en/login', ['email' => 'newowner@example.test', 'password' => 'long-enough-1'])->assertRedirect('/en/dashboard');
        $this->get('/en/dashboard')->assertOk()->assertSee('New palm farm')->assertSee('Scan again');
    }

    public function test_farm_requests_must_be_drawn_in_the_uae_and_farm_sized(): void
    {
        $base = ['name' => 'A', 'email' => 'a@example.test', 'phone' => '1', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1', 'farm_name' => 'F'];
        $this->post('/en/register/owner', $base)->assertSessionHasErrors('boundary');
        $this->post('/en/register/owner', [...$base, 'boundary' => json_encode([[48.85, 2.35], [48.86, 2.35], [48.86, 2.36]])])
            ->assertSessionHasErrors('boundary.0.0');
        $this->post('/en/register/owner', [...$base, 'boundary' => json_encode([[23.0, 53.0], [23.0, 54.0], [23.5, 54.0]])])
            ->assertSessionHasErrors('boundary');
        $this->assertSame(0, FarmRequest::count());
    }

    public function test_a_rescan_keeps_adopted_palms_and_their_codes(): void
    {
        $farm = Farm::firstWhere('slug', 'sample-farm-3');
        $farm->update(['boundary' => self::BOUNDARY]);
        app(ScanFarm::class)($farm);
        $palm = $farm->palms()->whereNotNull('detected_at')->whereDoesntHave('adoptions')->orderBy('number')->first();
        Adoption::create(['palm_id' => $palm->id, 'plan_id' => $farm->plans()->first()->id, 'visitor_name' => 'A', 'payment_method' => 'cash']);
        $codes = $farm->palms()->pluck('code')->sort()->values();

        $result = app(ScanFarm::class)($farm->fresh());

        $this->assertSame(0, $result['added']);
        $this->assertSame(0, $result['removed']);
        $this->assertEquals($codes, $farm->palms()->pluck('code')->sort()->values());
        $this->assertTrue(Palm::whereKey($palm->id)->exists());
    }

    public function test_owner_scans_only_their_own_farm(): void
    {
        $other = Farm::firstWhere('slug', 'sample-farm-2');
        $this->actingAs(User::firstWhere('email', 'owner@example.test'))
            ->post("/en/dashboard/farms/{$other->id}/scan")->assertForbidden();
    }

    public function test_the_messages_page_lists_conversations_and_opens_one(): void
    {
        $adopter = User::firstWhere('email', 'adopter@example.test');
        $this->actingAs($adopter)->get('/en/dashboard/messages')->assertOk()
            ->assertSee('Conversations')->assertSee('Sample farm 2')->assertSee('Sample family farm, Liwa')->assertSee('data-chat', false);

        $owner = User::firstWhere('email', 'owner@example.test');
        $this->actingAs($owner)->get("/en/dashboard/messages?farm=1&adopter={$adopter->id}")->assertOk()
            ->assertSee('Adopter (demo)')->assertSee('Can I come to the harvest?');
        $this->actingAs(User::firstWhere('email', 'admin@example.test'))->get('/en/dashboard/messages')->assertForbidden();
    }
}
