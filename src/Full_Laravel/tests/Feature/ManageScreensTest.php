<?php

namespace Tests\Feature;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\HarvestSignup;
use App\Models\Palm;
use App\Models\PalmUpdate;
use App\Models\Plan;
use App\Models\User;
use App\Support\IncomeReport;
use Database\Seeders\SampleFarmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The dashboard screens that took over from the old admin panel. */
class ManageScreensTest extends TestCase
{
    use RefreshDatabase;

    private Farm $farm;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(SampleFarmSeeder::class);
        $this->farm = Farm::firstWhere('slug', 'sample-farm');
    }

    private function owner(): User
    {
        $owner = User::factory()->create(['role' => 'family']);
        $this->farm->update(['owner_id' => $owner->id]);

        return $owner;
    }

    private function adoption(): Adoption
    {
        $user = auth()->user();
        $this->actingAs(User::factory()->create(['name' => 'Mariam', 'role' => 'adopter']))
            ->post('/en/palms/khalas-1/adopt', ['plan_id' => $this->farm->plans()->first()->id, 'visitor_phone' => '0501234567', 'payment_method' => 'link']);
        $user ? $this->actingAs($user) : auth()->logout();

        return Adoption::sole();
    }

    public function test_guests_are_sent_to_sign_in_and_admin_is_gone(): void
    {
        foreach (['farms', 'palms', 'plans', 'adoptions', 'updates', 'harvest', 'people', 'qr-sheet'] as $screen) {
            $this->get("/en/dashboard/{$screen}")->assertRedirect('/en/login');
        }
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/qr-sheet')->assertNotFound();
    }

    public function test_an_owner_sees_the_screens_of_their_own_farm_in_both_languages(): void
    {
        $this->actingAs($this->owner());
        $other = Farm::firstWhere('slug', 'sample-farm-2');

        foreach (['en', 'ar'] as $locale) {
            $this->get("/{$locale}/dashboard/palms")->assertOk()->assertSee('khalas-1')->assertDontSee($other->tr('name'));
            $this->get("/{$locale}/dashboard/plans")->assertOk();
            $this->get("/{$locale}/dashboard/adoptions")->assertOk();
            $this->get("/{$locale}/dashboard/updates")->assertOk();
            $this->get("/{$locale}/dashboard/harvest")->assertOk();
            $this->get("/{$locale}/dashboard/farms")->assertOk()->assertSee($this->farm->tr('name'));
        }
        $this->get('/ar/dashboard/palms')->assertSee('dir="rtl"', false)->assertSee('النخيل');
        $this->get('/en/dashboard/qr-sheet')->assertOk()->assertSee('/ar/palms/khalas-1');
        $this->get('/en/dashboard/people')->assertForbidden();
        $this->get('/en/dashboard/farms/new')->assertForbidden();
        $this->get('/en/dashboard/palms/'.$other->palms()->first()->slug.'/edit')->assertForbidden();
        $this->get('/en/dashboard/qr-sheet?farm='.$other->id)->assertOk()->assertDontSee($other->tr('name'));
    }

    public function test_lists_search_filter_and_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team']));

        $this->get('/en/dashboard/palms?q=khalas&farm='.$this->farm->id)->assertOk()->assertSee('khalas-1')->assertDontSee('lulu-2');
        $this->get('/en/dashboard/palms?status=harvest&farm='.$this->farm->id)->assertOk()->assertDontSee('khalas-1');
        $total = Palm::count();
        $this->get('/en/dashboard/palms')->assertSee("{$total} results")->assertSee('Page 1 of '.(int) ceil($total / 50));
        $this->get('/en/dashboard/palms?page=2')->assertOk()->assertSee('rel="prev"', false);
        $this->get('/en/dashboard/farms?q=nothing-like-this')->assertSee('Nothing matches this search.');
    }

    public function test_an_owner_confirms_a_payment_with_the_amount_and_income_counts_it(): void
    {
        $adoption = $this->adoption();
        $this->actingAs($this->owner());

        $this->get('/en/dashboard/adoptions?payment=pending')->assertSee('Mariam')->assertSee('Confirm payment');
        $this->post("/en/dashboard/adoptions/{$adoption->public_token}/confirm", ['amount_aed' => 120])->assertSessionHas('status');

        $adoption->refresh();
        $this->assertSame(PaymentStatus::Confirmed, $adoption->payment_status);
        $this->assertEquals(120, $adoption->amount_aed);
        $this->assertSame(PalmStatus::Adopted, $adoption->palm->status);
        $report = IncomeReport::make();
        $this->assertSame(1, $report->confirmed);
        $this->assertEquals(120, $report->receivedAed);

        // Another farm's owner cannot touch it.
        $this->actingAs(User::factory()->create(['role' => 'family']))
            ->post("/en/dashboard/adoptions/{$adoption->public_token}/cancel")->assertForbidden();
    }

    public function test_an_owner_cancels_after_a_confirm_dialog_and_the_palm_is_free_again(): void
    {
        $adoption = $this->adoption();
        $this->actingAs($this->owner());

        $this->get('/en/dashboard/adoptions')->assertSee('data-confirm=', false);
        $this->post("/en/dashboard/adoptions/{$adoption->public_token}/cancel")->assertSessionHas('status');

        $this->assertSame(PaymentStatus::Cancelled, $adoption->fresh()->payment_status);
        $this->assertSame(PalmStatus::Available, Palm::firstWhere('slug', 'khalas-1')->status);
        $this->post("/en/dashboard/adoptions/{$adoption->public_token}/cancel")->assertStatus(422);
    }

    public function test_an_owner_fixes_a_visitors_contact(): void
    {
        $adoption = $this->adoption();
        $this->actingAs($this->owner());

        $this->get("/en/dashboard/adoptions/{$adoption->public_token}/edit")->assertOk()->assertSee('0501234567');
        $this->put("/en/dashboard/adoptions/{$adoption->public_token}", ['visitor_name' => 'Mariam A', 'visitor_phone' => '', 'visitor_email' => ''])
            ->assertSessionHasErrors(['visitor_phone', 'visitor_email']);
        $this->put("/en/dashboard/adoptions/{$adoption->public_token}", ['visitor_name' => 'Mariam A', 'visitor_phone' => '0509999999'])
            ->assertRedirect('/en/dashboard/adoptions');
        $this->assertSame('0509999999', $adoption->fresh()->visitor_phone);
        $this->assertSame(PaymentStatus::Pending, $adoption->fresh()->payment_status);
    }

    public function test_an_owner_edits_a_palm_and_its_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->owner());
        $palm = Palm::firstWhere('slug', 'khalas-1');

        $form = ['farm_id' => $this->farm->id, 'number' => $palm->number, 'variety_en' => 'Khalas', 'variety_ar' => 'خلاص',
            'story_en' => 'The oldest palm by the well.', 'keeper_name' => 'Saeed', 'slug' => 'khalas-1'];
        $this->put('/en/dashboard/palms/khalas-1', [...$form, 'photo' => UploadedFile::fake()->image('palm.jpg', 3000, 2000)])
            ->assertRedirect('/en/dashboard/palms/khalas-1/edit');
        $palm->refresh();
        $this->assertSame('Saeed', $palm->keeper_name);
        Storage::disk('public')->assertExists($palm->photo_path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($palm->photo_path));
        $this->assertSame([1600, 1067], [$w, $h]);
        $this->get('/en/dashboard/palms/khalas-1/edit')->assertOk()->assertSee($palm->photoUrl(), false);
        $this->get('/en/dashboard/palms')->assertOk()->assertSee($palm->photoUrl(), false);
        $this->get('/en/palms/khalas-1')->assertSee('The oldest palm by the well.');

        // Two palms of one farm cannot share a number, and a status is not set from this form.
        $lulu = Palm::firstWhere('slug', 'lulu-2');
        $this->put('/en/dashboard/palms/lulu-2', [...$form, 'slug' => 'lulu-2', 'status' => 'harvest'])->assertSessionHasErrors('number');
        $this->put('/en/dashboard/palms/lulu-2', [...$form, 'number' => $lulu->number, 'slug' => 'lulu-2', 'status' => 'harvest'])->assertSessionHasNoErrors();
        $this->assertSame(PalmStatus::Available, $lulu->fresh()->status);

        // A new palm, with a link name made for it.
        $this->post('/en/dashboard/palms', [...$form, 'number' => 999, 'slug' => ''])->assertSessionHasNoErrors();
        $this->assertNotEmpty($this->farm->palms()->where('number', 999)->value('slug'));
    }

    public function test_plans_are_created_edited_and_turned_off(): void
    {
        $this->actingAs($this->owner());
        $form = ['farm_id' => $this->farm->id, 'name_en' => 'Two seasons', 'name_ar' => 'موسمان', 'price_aed' => 800, 'dates_kg' => 20, 'active' => 1];

        $this->post('/en/dashboard/plans', [...$form, 'price_aed' => 0])->assertSessionHasErrors('price_aed');
        $this->post('/en/dashboard/plans', $form)->assertRedirect('/en/dashboard/plans');
        $plan = Plan::firstWhere('name_en', 'Two seasons');
        $this->assertTrue($plan->active);

        $this->post("/en/dashboard/plans/{$plan->id}/toggle");
        $this->assertFalse($plan->fresh()->active);
        $this->put("/en/dashboard/plans/{$plan->id}", [...$form, 'price_aed' => 900, 'active' => 0])->assertSessionHasNoErrors();
        $this->assertEquals(900, $plan->fresh()->price_aed);

        // Not for a farm the owner does not own.
        $other = Farm::firstWhere('slug', 'sample-farm-2');
        $this->post('/en/dashboard/plans', [...$form, 'farm_id' => $other->id])->assertSessionHasErrors('farm_id');
        $this->get('/en/dashboard/plans/'.$other->plans()->first()->id.'/edit')->assertForbidden();
    }

    public function test_farms_are_edited_by_their_owner_and_created_by_the_team(): void
    {
        $this->actingAs($this->owner());
        $this->put("/en/dashboard/farms/{$this->farm->id}", [
            'name_en' => 'Al Nakheel', 'name_ar' => 'النخيل', 'payment_link' => 'https://pay.example.test/family', 'is_sample' => 0,
        ])->assertRedirect('/en/dashboard/farms');
        $this->farm->refresh();
        $this->assertSame('Al Nakheel', $this->farm->name_en);
        $this->assertTrue($this->farm->is_sample); // only the team takes the sample label off
        $this->put("/en/dashboard/farms/{$this->farm->id}", ['name_en' => 'X', 'name_ar' => 'X', 'payment_link' => 'not a link'])->assertSessionHasErrors('payment_link');

        $this->actingAs(User::factory()->create(['role' => 'team']));
        $this->post('/en/dashboard/farms', ['name_en' => 'Hand-drawn farm', 'name_ar' => 'مزرعة', 'lat' => 23.1, 'lng' => 53.6, 'is_sample' => 0])
            ->assertRedirect('/en/dashboard/farms');
        $this->assertFalse(Farm::firstWhere('name_en', 'Hand-drawn farm')->is_sample);
    }

    public function test_keeper_only_posts_updates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'keeper']));

        $this->get('/en/dashboard')->assertRedirect('/en/dashboard/updates');
        $this->get('/en/dashboard/updates')->assertOk()->assertDontSee('/en/dashboard/palms');
        $this->get('/ar/dashboard/updates/new')->assertOk()->assertSee('capture="environment"', false);
        foreach (['farms', 'palms', 'plans', 'adoptions', 'harvest', 'people', 'qr-sheet', 'messages'] as $screen) {
            $this->get("/en/dashboard/{$screen}")->assertForbidden();
        }
        $this->get('/en/dashboard/overview')->assertRedirect('/en/dashboard/updates');
    }

    public function test_keeper_posts_an_update_with_a_photo_that_shows_on_the_palm_page(): void
    {
        Storage::fake('public');
        $keeper = User::factory()->create(['role' => 'keeper']);
        $this->actingAs($keeper);
        $palm = Palm::firstWhere('slug', 'lulu-2');

        $this->post('/en/dashboard/updates', ['farm_id' => $this->farm->id, 'palm_number' => 9999, 'text_en' => 'x'])->assertSessionHasErrors('palm_number');
        $this->post('/en/dashboard/updates', [
            'farm_id' => $this->farm->id, 'palm_number' => $palm->number,
            'text_en' => 'First flowers this week', 'text_ar' => 'أول طلع هذا الأسبوع',
            'photo' => UploadedFile::fake()->image('farm.jpg', 800, 600),
        ])->assertRedirect('/en/dashboard/updates');

        $update = PalmUpdate::where('palm_id', $palm->id)->sole();
        $this->assertSame($keeper->id, $update->author_id);
        $this->assertSame($palm->farm_id, $update->farm_id);
        Storage::disk('public')->assertExists($update->photo_path);
        $this->get('/en/palms/lulu-2')->assertSee('First flowers this week');
        $this->get('/ar/palms/lulu-2')->assertSee('أول طلع هذا الأسبوع');

        // Keepers see and change only their own updates.
        $sample = PalmUpdate::whereKeyNot($update->id)->first();
        $this->get('/en/dashboard/updates')->assertSee('First flowers this week')->assertDontSee($sample->text_en);
        $this->get("/en/dashboard/updates/{$sample->id}/edit")->assertForbidden();
        $this->delete("/en/dashboard/updates/{$sample->id}")->assertForbidden();
        $this->get("/en/dashboard/updates/{$update->id}/send")->assertForbidden();
        $this->delete("/en/dashboard/updates/{$update->id}")->assertRedirect('/en/dashboard/updates');
        $this->assertModelMissing($update);
        Storage::disk('public')->assertMissing($update->photo_path);
    }

    public function test_an_empty_update_is_refused(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'keeper']));

        $this->post('/en/dashboard/updates', ['farm_id' => $this->farm->id, 'text_en' => '', 'text_ar' => ''])->assertSessionHasErrors('text_ar');
        $this->assertSame(1, PalmUpdate::count()); // only the seeded sample update
    }

    public function test_the_owner_sends_an_update_to_paid_adopters_on_whatsapp(): void
    {
        $adoption = $this->adoption();
        $owner = $this->owner();
        $this->actingAs($owner)->post("/en/dashboard/adoptions/{$adoption->public_token}/confirm");
        $update = PalmUpdate::create(['farm_id' => $this->farm->id, 'palm_id' => $adoption->palm_id, 'text_en' => 'Bunches tied']);

        $this->get("/en/dashboard/updates/{$update->id}/send")->assertOk()->assertSee('wa.me/971501234567', false)->assertSee('Mariam');
    }

    public function test_harvest_sign_ups_are_listed_counted_and_deleted(): void
    {
        HarvestSignup::create(['name' => 'Fatima', 'phone' => '0501112222', 'guests' => 3]);
        HarvestSignup::create(['name' => 'Omar', 'email' => 'omar@example.test', 'guests' => 2]);
        $this->actingAs(User::factory()->create(['role' => 'team']));

        $this->get('/en/dashboard/harvest')->assertOk()->assertSee('Fatima')->assertSee('5 people in total');
        $this->get('/en/dashboard/harvest?q=omar')->assertSee('Omar')->assertDontSee('Fatima');
        $this->delete('/en/dashboard/harvest/'.HarvestSignup::firstWhere('name', 'Omar')->id)->assertSessionHas('status');
        $this->assertSame(1, HarvestSignup::count());

        // An owner sees only the sign-ups of their own adopters.
        $this->actingAs($this->owner())->get('/en/dashboard/harvest')->assertDontSee('Fatima');
    }

    public function test_the_team_adds_a_keeper_account_that_can_sign_in(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'family']))->get('/en/dashboard/people/new')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'team']));

        $this->get('/ar/dashboard/people/new')->assertOk();
        $this->post('/en/dashboard/people', ['name' => 'Saeed', 'email' => 'saeed@example.test', 'role' => 'keeper', 'password' => 'short'])
            ->assertSessionHasErrors('password');
        $this->post('/en/dashboard/people', ['name' => 'Saeed', 'email' => 'saeed@example.test', 'role' => 'keeper', 'password' => 'a-long-keeper-pass'])
            ->assertRedirect('/en/dashboard/people');
        $this->assertSame(UserRole::Keeper, User::firstWhere('email', 'saeed@example.test')->role);
        $this->get('/en/dashboard/people?role=keeper')->assertSee('saeed@example.test');

        $this->post('/en/logout');
        $this->post('/en/login', ['email' => 'saeed@example.test', 'password' => 'a-long-keeper-pass'])->assertRedirect('/en/dashboard');
    }
}
