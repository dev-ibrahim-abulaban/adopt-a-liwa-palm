<?php

namespace Tests\Feature;

use App\Actions\ApproveFarmRequest;
use App\Actions\DetectPlots;
use App\Enums\UserRole;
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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlotsTest extends TestCase
{
    use RefreshDatabase;

    /** Three farms south of the sample farms: two side by side across a 10 m track, one further east. [south, west, north, east] */
    private const FARMS = [
        [22.9000, 53.5000, 22.9010, 53.5012],
        [22.9000, 53.50130, 22.9010, 53.5025],
        [22.8994, 53.5045, 22.9004, 53.5057],
    ];

    private const BBOX = [22.8980, 53.4985, 22.9025, 53.5075];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([SampleFarmSeeder::class, DemoSeeder::class]);
        config(['palm.plots.preview' => sys_get_temp_dir().'/plots-test.png']);

        // No internet in tests: the "satellite" draws the farms above as rows of dark green crowns on sand.
        $this->app->bind(TileSource::class, fn () => new class('', '') extends TileSource
        {
            public function mosaic(int $z, int $x0, int $y0, int $x1, int $y1): GdImage
            {
                $img = imagecreatetruecolor($x1 - $x0, $y1 - $y0);
                imagefill($img, 0, 0, imagecolorallocate($img, 222, 188, 140));
                $crown = imagecolorallocate($img, 44, 70, 36);
                foreach (PlotsTest::farms() as [$s, $w, $n, $e]) {
                    $mpp = WebMercator::metresPerPixel($s, $z);
                    $step = 7 / $mpp;
                    $size = max(2, (int) round(8 / $mpp));
                    for ($y = WebMercator::y($n, $z) + $step / 2; $y < WebMercator::y($s, $z); $y += $step) {
                        for ($x = WebMercator::x($w, $z) + $step / 2; $x < WebMercator::x($e, $z); $x += $step) {
                            imagefilledellipse($img, (int) round($x - $x0), (int) round($y - $y0), $size, $size, $crown);
                        }
                    }
                }

                return $img;
            }
        });
    }

    public static function farms(): array
    {
        return self::FARMS;
    }

    public function test_plots_are_found_on_a_drawn_image_and_keep_their_numbers(): void
    {
        $first = DetectPlots::make()(self::BBOX);
        $this->assertSame(3, $first['added']);

        $plots = Farm::whereNotNull('plot_number')->orderBy('plot_number')->get();
        $this->assertSame([1, 2, 3], $plots->pluck('plot_number')->all());
        foreach ($plots as $plot) {
            $this->assertNull($plot->owner_id);
            $this->assertTrue($plot->isUnclaimedPlot());
        }

        // Each plot covers one farm: its centre is inside it and its area is about the farm's.
        $matched = [];
        foreach ($plots as $plot) {
            foreach (self::FARMS as $i => [$s, $w, $n, $e]) {
                if ($plot->lat > $s && $plot->lat < $n && $plot->lng > $w && $plot->lng < $e) {
                    $matched[$plot->plot_number] = $i;
                    $farm = [[$s, $w], [$s, $e], [$n, $e], [$n, $w]];
                    $this->assertEqualsWithDelta(WebMercator::area($farm), WebMercator::area($plot->boundary), 0.3 * WebMercator::area($farm));
                }
            }
        }
        // Numbered north to south, then west to east: the two farms on the same row first, west one first.
        $this->assertSame([1 => 0, 2 => 1, 3 => 2], $matched);

        // A second run finds the same plots: nothing new, and the numbers stay.
        $again = DetectPlots::make()(self::BBOX);
        $this->assertSame(0, $again['added']);
        $this->assertSame(3, $again['kept']);
        $this->assertSame($matched, Farm::whereNotNull('plot_number')->orderBy('plot_number')->get()
            ->mapWithKeys(fn ($p) => [$p->plot_number => collect(self::FARMS)->search(fn ($f) => $p->lat > $f[0] && $p->lat < $f[2] && $p->lng > $f[1] && $p->lng < $f[3])])->all());
    }

    public function test_new_plots_are_numbered_after_the_existing_ones_and_samples_are_skipped(): void
    {
        $square = fn (float $lat, float $lng) => ['boundary' => [[$lat, $lng], [$lat, $lng + 0.001], [$lat + 0.001, $lng + 0.001], [$lat + 0.001, $lng]], 'area_m2' => 10000];
        $sample = Farm::where('is_sample', true)->first();
        $result = DetectPlots::make()->save([$square(22.95, 53.60), $square(22.96, 53.61), $square($sample->lat - 0.0005, $sample->lng - 0.0005)]);
        $this->assertSame(['found' => 3, 'added' => 2, 'kept' => 0, 'skipped' => 1], $result);
        // The northern one first.
        $this->assertEqualsWithDelta(22.9605, Farm::firstWhere('plot_number', 1)->lat, 0.001);

        DetectPlots::make()->save([$square(22.95, 53.60), $square(22.97, 53.62)]);
        $this->assertSame(3, Farm::firstWhere('plot_number', 3)?->plot_number);
        $this->assertEqualsWithDelta(22.9705, Farm::firstWhere('plot_number', 3)->lat, 0.001);
        $this->assertEqualsWithDelta(22.9505, Farm::firstWhere('plot_number', 2)->lat, 0.001);
    }

    public function test_the_map_loads_palms_by_view_and_by_search(): void
    {
        $palm = Palm::whereNotNull('lat')->orderBy('id')->first();
        $box = implode(',', [$palm->lat - 0.001, $palm->lng - 0.001, $palm->lat + 0.001, $palm->lng + 0.001]);

        $json = $this->getJson("/en/map/palms?bbox={$box}")->assertOk()->json();
        $this->assertContains($palm->id, array_column($json['palms'], 'id'));
        foreach ($json['palms'] as $p) {
            $this->assertEqualsWithDelta($palm->lat, $p['lat'], 0.0011);
        }

        // Too far out for single palms: nothing is sent.
        $this->getJson('/en/map/palms?bbox=22.5,53.0,23.5,54.0')->assertOk()->assertJson(['palms' => [], 'more' => true]);
        $this->getJson('/en/map/palms?bbox=nope')->assertUnprocessable();

        $this->getJson('/en/map/palms?q='.urlencode($palm->code))->assertOk()->assertJsonPath('palms.0.id', $palm->id);

        // The home page carries the farms, not the palms.
        $map = $this->get('/en')->assertOk()->viewData('map');
        $this->assertSame([], $map['palms']);
        $this->assertNotEmpty($map['farms']);
        $this->assertStringEndsWith('/en/map/palms', $map['palmsUrl']);
    }

    public function test_an_unclaimed_plot_cannot_be_adopted_until_its_owner_is_approved(): void
    {
        $plot = Farm::create([
            'slug' => 'plot-7', 'name_en' => 'Plot 7', 'name_ar' => 'أرض رقم 7', 'location' => 'Liwa',
            'lat' => 22.9005, 'lng' => 53.5006, 'plot_number' => 7, 'is_sample' => false,
            'boundary' => [[22.9, 53.5], [22.9, 53.5012], [22.901, 53.5012], [22.901, 53.5]],
        ]);
        $palm = Palm::create(['farm_id' => $plot->id, 'number' => 1, 'code' => 'LW-TEST-0001', 'slug' => 'lw-test-0001',
            'variety_en' => 'Date palm', 'variety_ar' => 'نخلة تمر', 'lat' => 22.9005, 'lng' => 53.5006]);

        $adopter = User::firstWhere('role', UserRole::Adopter);
        $this->get("/en/palms/{$palm->slug}")->assertOk()->assertSee('No owner yet')->assertDontSee('Send adoption request');
        $this->actingAs($adopter)->post("/en/palms/{$palm->slug}/adopt", ['plan_id' => 1, 'payment_method' => 'cash'])
            ->assertSessionHasErrors();
        $this->assertSame(0, $palm->adoptions()->count());
        auth()->logout();

        // The plot and its palm are not on the public map until an owner is approved.
        $this->assertNotContains('Plot 7', collect($this->get('/en')->viewData('map')['farms'])->pluck('name')->all());
        $box = '22.899,53.499,22.902,53.502';
        $this->assertSame([], $this->getJson("/en/map/palms?bbox={$box}")->json('palms'));
        $this->assertSame([], $this->getJson('/en/map/palms?q=LW-TEST-0001')->json('palms'));

        // Owners sign up with an account only, then claim plot 7 in the dashboard with proof.
        Storage::fake('local');
        $this->get('/en/register?as=owner')->assertOk()->assertDontSee('Choose your plot');
        $owner = User::create(['name' => 'Plot Owner', 'email' => 'plot@example.test', 'phone' => '+971500000009', 'password' => 'long-enough-1', 'role' => UserRole::Family]);
        $rival = User::create(['name' => 'Rival', 'email' => 'rival@example.test', 'phone' => '1', 'password' => 'long-enough-1', 'role' => UserRole::Family]);
        $claim = fn (int $n) => ['plot_number' => $n, 'farm_name' => 'Al Nakheel', 'area' => 'Mezaira\'a', 'proof' => UploadedFile::fake()->image('deed.jpg')];

        $this->actingAs($owner)->post('/en/dashboard/claim', $claim(999))->assertSessionHasErrors('plot_number');
        $this->post('/en/dashboard/claim', $claim(7))->assertSessionHasNoErrors();
        $this->post('/en/dashboard/claim', $claim(7))->assertSessionHasErrors('plot_number');
        // Someone else cannot claim the same plot while it waits.
        $this->actingAs($rival)->post('/en/dashboard/claim', $claim(7))->assertSessionHasErrors('plot_number');
        $this->assertSame(1, FarmRequest::count());

        $request = FarmRequest::sole();
        $this->assertSame($plot->id, $request->plot_id);
        $this->assertSame($plot->boundary, $request->boundary);
        // The proof is private: not under public storage, and only the team and the claimant can open it.
        $this->assertStringStartsWith('proofs/'.$owner->id.'/', $request->proof_path);
        $this->get("/en/dashboard/farm-requests/{$request->id}/proof")->assertForbidden();
        auth()->logout();
        $this->get("/en/dashboard/farm-requests/{$request->id}/proof")->assertRedirect('/en/login');
        $this->actingAs($owner)->get("/en/dashboard/farm-requests/{$request->id}/proof")->assertOk();

        // The team rejects with a reason; the owner sees it and can claim again.
        $admin = User::firstWhere('role', UserRole::Team);
        $this->actingAs($admin)->post("/en/dashboard/farm-requests/{$request->id}/reject", [])->assertSessionHasErrors('reason');
        $this->post("/en/dashboard/farm-requests/{$request->id}/reject", ['reason' => 'The deed is for another plot.'])->assertSessionHas('status');
        $this->assertSame(FarmRequest::REJECTED, $request->fresh()->status);
        $this->actingAs($owner)->get('/en/dashboard/claim')->assertSee('The deed is for another plot.')->assertSee('name="proof"', false);
        $this->post('/en/dashboard/claim', $claim(7))->assertSessionHasNoErrors();
        $request = FarmRequest::where('status', FarmRequest::PENDING)->sole();

        $farm = (new ApproveFarmRequest)($request, User::firstWhere('role', UserRole::Team));
        $this->assertSame($plot->id, $farm->id);
        $plot->refresh();
        $this->assertSame(7, $plot->plot_number);
        $this->assertNotNull($plot->claimed_at);
        $this->assertSame('Al Nakheel', $plot->name_en);
        $this->assertSame('plot@example.test', $plot->owner->email);
        $this->assertSame(1, User::where('email', 'plot@example.test')->count());
        // Now the plot and its palm are on the public map.
        $this->assertContains('Al Nakheel', collect($this->get('/en')->viewData('map')['farms'])->pluck('name')->all());
        $this->assertSame([$palm->id], array_column($this->getJson("/en/map/palms?bbox={$box}")->json('palms'), 'id'));
        $this->assertTrue($plot->acceptsAdoptions());
        $this->assertSame(1, $plot->palms()->count());

        // Now the palm can be adopted.
        $plan = $plot->plans()->first();
        $this->actingAs($adopter)->post("/en/palms/{$palm->slug}/adopt", ['plan_id' => $plan->id, 'payment_method' => 'cash'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $palm->adoptions()->count());

        // A second request for the same plot cannot be approved.
        $other = FarmRequest::create(['user_id' => $rival->id, 'name' => 'Late', 'phone' => '1', 'farm_name' => 'Late farm', 'email' => 'late@example.test', 'boundary' => $plot->boundary, 'plot_id' => $plot->id, 'status' => FarmRequest::PENDING]);
        $this->expectException(ValidationException::class);
        (new ApproveFarmRequest)($other, User::firstWhere('role', UserRole::Team));
    }
}
