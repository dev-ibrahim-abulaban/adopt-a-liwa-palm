<?php

namespace Tests\Feature;

use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Adoptions\Pages\ListAdoptions;
use App\Filament\Resources\PalmUpdates\Pages\CreatePalmUpdate;
use App\Models\Adoption;
use App\Models\Palm;
use App\Models\PalmUpdate;
use App\Models\Plan;
use App\Models\User;
use App\Support\IncomeReport;
use Database\Seeders\SampleFarmSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(SampleFarmSeeder::class);
    }

    private function adoption(): Adoption
    {
        $user = auth()->user();
        $this->actingAs(User::factory()->create(['name' => 'Mariam', 'role' => 'adopter']))
            ->post('/en/palms/khalas-1/adopt', [
                'plan_id' => Plan::first()->id,
                'visitor_phone' => '0501234567',
                'payment_method' => 'link',
            ]);
        if ($user) {
            $this->actingAs($user);
        }

        return Adoption::sole();
    }

    public function test_guests_are_sent_to_the_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/qr-sheet')->assertRedirect('/admin/login');
    }

    public function test_family_sees_requests_income_and_qr_codes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'family']));

        $this->get('/admin')->assertOk()->assertSee('Received by the family');
        $this->get('/admin/adoptions')->assertOk();
        $this->get('/admin/palms')->assertOk();
        $this->get('/admin/harvest-signups')->assertOk();
        $this->get('/admin/qr-sheet')->assertOk()->assertSee('/ar/palms/khalas-1');
    }

    public function test_keeper_only_posts_updates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'keeper']));

        $this->get('/admin/palm-updates')->assertOk();
        $this->get('/admin/palm-updates/create')->assertOk();
        $this->get('/admin/adoptions')->assertForbidden();
        $this->get('/admin/palms')->assertForbidden();
        $this->get('/admin/farms')->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Received by the family');
    }

    public function test_family_confirms_a_payment_and_income_counts_it(): void
    {
        $adoption = $this->adoption();
        $this->actingAs(User::factory()->create(['role' => 'family']));

        Livewire::test(ListAdoptions::class)
            ->callAction(TestAction::make('confirm')->table($adoption), data: ['amount_aed' => 120])
            ->assertHasNoActionErrors();

        $adoption->refresh();
        $this->assertSame(PaymentStatus::Confirmed, $adoption->payment_status);
        $this->assertEquals(120, $adoption->amount_aed);
        $this->assertSame(PalmStatus::Adopted, $adoption->palm->status);

        $report = IncomeReport::make();
        $this->assertSame(1, $report->confirmed);
        $this->assertEquals(120, $report->receivedAed);
        $this->assertEquals(5 * 6, $report->bulkValueAed);
    }

    public function test_family_cancels_and_the_palm_is_free_again(): void
    {
        $adoption = $this->adoption();
        $this->actingAs(User::factory()->create(['role' => 'family']));

        Livewire::test(ListAdoptions::class)->callAction(TestAction::make('cancel')->table($adoption));

        $this->assertSame(PaymentStatus::Cancelled, $adoption->fresh()->payment_status);
        $this->assertSame(PalmStatus::Available, Palm::firstWhere('slug', 'khalas-1')->status);
    }

    public function test_keeper_posts_an_update_that_shows_on_the_palm_page(): void
    {
        $keeper = User::factory()->create(['role' => 'keeper']);
        $this->actingAs($keeper);
        $palm = Palm::firstWhere('slug', 'lulu-2');

        Livewire::test(CreatePalmUpdate::class)
            ->fillForm(['palm_id' => $palm->id, 'text_en' => 'First flowers this week', 'text_ar' => 'أول طلع هذا الأسبوع'])
            ->call('create')
            ->assertHasNoFormErrors();

        $update = PalmUpdate::where('palm_id', $palm->id)->sole();
        $this->assertSame($keeper->id, $update->author_id);
        $this->assertSame($palm->farm_id, $update->farm_id);

        $this->get('/en/palms/lulu-2')->assertSee('First flowers this week');
        $this->get('/ar/palms/lulu-2')->assertSee('أول طلع هذا الأسبوع');
    }

    public function test_an_empty_update_is_refused(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'keeper']));

        Livewire::test(CreatePalmUpdate::class)->fillForm(['text_en' => '', 'text_ar' => ''])->call('create')
            ->assertHasErrors();
        $this->assertSame(1, PalmUpdate::count()); // only the seeded sample update
    }
}
