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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_a_farm_owner_signs_up_claims_a_plot_and_the_admin_approves_and_scans(): void
    {
        Storage::fake('local');
        $plot = Farm::create([
            'slug' => 'plot-501', 'name_en' => 'Plot 501', 'name_ar' => 'أرض رقم 501', 'location' => 'Liwa',
            'lat' => 23.1495, 'lng' => 53.60055, 'plot_number' => 501, 'is_sample' => false, 'boundary' => self::BOUNDARY,
        ]);

        // The public sign-up is only an account: no map, no plot.
        $this->get('/en/register?as=owner')->assertOk()->assertSee('upload proof of ownership')->assertDontSee('data-draw', false);
        $this->post('/en/register/owner', [
            'name' => 'Owner Request', 'email' => 'newowner@example.test', 'phone' => '+971500000001',
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
        ])->assertRedirect('/en/dashboard/claim');
        $owner = User::firstWhere('email', 'newowner@example.test');
        $this->assertSame(UserRole::Family, $owner->role);
        $this->assertAuthenticatedAs($owner);

        // In the dashboard the owner picks the plot and sends proof.
        $this->get('/en/dashboard')->assertOk()->assertSee('Claim your plot')->assertSee('data-plots', false);
        $this->get('/en/dashboard/farm')->assertNotFound();
        $this->post('/en/dashboard/claim', ['plot_number' => 501, 'farm_name' => 'New palm farm', 'area' => 'Hamim',
            'proof' => UploadedFile::fake()->create('title-deed.pdf', 120, 'application/pdf')])
            ->assertRedirect('/en/dashboard/claim')->assertSessionHasNoErrors();

        $request = FarmRequest::sole();
        $this->assertSame(FarmRequest::PENDING, $request->status);
        $this->assertSame($owner->id, $request->user_id);
        $this->assertSame($plot->id, $request->plot_id);
        Storage::disk('local')->assertExists($request->proof_path);
        $this->get('/en/dashboard/claim')->assertSee('Waiting for approval')->assertDontSee('name="proof"', false);
        // Not on the public map yet.
        $this->assertNotContains('Plot 501', collect($this->get('/en')->viewData('map')['farms'])->pluck('name')->all());

        $admin = User::firstWhere('email', 'admin@example.test');
        $this->actingAs($admin)->get('/en/dashboard/requests')->assertOk()->assertSee('New palm farm')->assertSee('Open the proof')->assertSee('Plot 501');
        $this->get("/en/dashboard/farm-requests/{$request->id}/proof")->assertOk();
        $this->actingAs(User::firstWhere('email', 'owner@example.test'))
            ->post("/en/dashboard/farm-requests/{$request->id}/approve")->assertForbidden();
        $this->get("/en/dashboard/farm-requests/{$request->id}/proof")->assertForbidden();

        $this->actingAs($admin)->post("/en/dashboard/farm-requests/{$request->id}/approve")->assertSessionHas('status');

        $farm = $plot->fresh();
        $this->assertSame(FarmRequest::APPROVED, $request->fresh()->status);
        $this->assertSame('New palm farm', $farm->name_en);
        $this->assertSame($owner->id, $farm->owner_id);
        $this->assertSame(1, User::where('email', 'newowner@example.test')->count());
        $this->assertNotNull($farm->scanned_at);
        // About 110 m / 9 m per palm on each side.
        $this->assertGreaterThan(100, $farm->palms()->count());
        $this->assertMatchesRegularExpression('/^LW-\d{3}-\d{4}$/', $farm->palms()->first()->code);
        foreach ($farm->palms as $palm) {
            $this->assertTrue(WebMercator::inside($palm->lat, $palm->lng, self::BOUNDARY));
        }
        // Now the farm is on the public map, with its palms.
        $this->assertContains('New palm farm', collect($this->get('/en')->viewData('map')['farms'])->pluck('name')->all());

        $this->actingAs($owner)->get('/en/dashboard')->assertOk()->assertSee('New palm farm')->assertSee('Scan again');
        $this->get('/en/dashboard/claim')->assertSee('is your farm now');
    }

    public function test_a_claim_needs_a_free_plot_and_proof(): void
    {
        Storage::fake('local');
        $owner = User::create(['name' => 'A', 'email' => 'a@example.test', 'phone' => '1', 'password' => 'long-enough-1', 'role' => UserRole::Family]);
        Farm::create(['slug' => 'plot-502', 'name_en' => 'Plot 502', 'name_ar' => 'أرض رقم 502', 'location' => 'Liwa',
            'lat' => 23.1495, 'lng' => 53.60055, 'plot_number' => 502, 'is_sample' => false, 'boundary' => self::BOUNDARY]);
        $base = ['plot_number' => 502, 'farm_name' => 'F'];
        $pdf = fn () => UploadedFile::fake()->create('deed.pdf', 50, 'application/pdf');

        $this->actingAs($owner)->post('/en/dashboard/claim', $base)->assertSessionHasErrors('proof');
        $this->post('/en/dashboard/claim', [...$base, 'proof' => UploadedFile::fake()->create('run.exe', 10)])->assertSessionHasErrors('proof');
        $this->post('/en/dashboard/claim', [...$base, 'plot_number' => 999, 'proof' => $pdf()])->assertSessionHasErrors('plot_number');
        $this->assertSame(0, FarmRequest::count());

        // Adopters cannot claim plots.
        $this->actingAs(User::firstWhere('role', UserRole::Adopter))->post('/en/dashboard/claim', [...$base, 'proof' => $pdf()])->assertForbidden();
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
