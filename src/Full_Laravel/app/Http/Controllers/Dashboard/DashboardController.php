<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Conversation;
use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\FarmRequest;
use App\Models\Message;
use App\Models\Palm;
use App\Models\User;
use App\Support\DashNav;
use App\Support\IncomeReport;
use App\Support\MapData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One dashboard, three views: the super admin sees everything, a farm owner
 * runs their own farm, and an adopter follows their palms. Each section of
 * the sidebar is its own screen (/{locale}/dashboard/{section}).
 */
class DashboardController extends Controller
{
    public const SECTIONS = 'overview|farms|map|adoptions|people|requests|farm|claim|palms';

    public function __invoke(Request $request, ?string $section = null): View|RedirectResponse
    {
        $user = $request->user();
        if (! in_array($user->role, [UserRole::Team, UserRole::Family, UserRole::Adopter], true)) {
            return redirect('/admin');
        }

        $sections = DashNav::sections($user);
        $section ??= $sections[0];
        abort_unless(in_array($section, $sections, true), 404);

        return match ($user->role) {
            UserRole::Team => $this->admin($user, $section),
            UserRole::Family => $this->owner($request, $user, $section),
            default => $this->adopter($user, $section),
        };
    }

    private function admin(User $user, string $section): View
    {
        $pending = FarmRequest::with('user', 'plot')->where('status', FarmRequest::PENDING)->oldest()->get();
        $statusCounts = Palm::query()->whereHas('farm', fn ($q) => $q->onMap())
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $data = ['user' => $user, 'section' => $section, 'statusCounts' => $statusCounts, 'palmCount' => $statusCounts->sum(), 'income' => IncomeReport::make()];

        $data += match ($section) {
            'overview' => [
                'farmCount' => Farm::onMap()->count(),
                'ownedCount' => Farm::onMap()->whereNotNull('owner_id')->count(),
                'adopterCount' => Adoption::where('payment_status', '!=', PaymentStatus::Cancelled)
                    ->selectRaw('count(distinct coalesce(cast(adopter_id as text), visitor_name)) as n')->value('n'),
                'pendingCount' => $pending->count(),
                'adoptions' => Adoption::with('palm.farm', 'adopter')->latest()->limit(5)->get(),
            ],
            // Farms with an owner or drawn by hand; plots found by satellite stay off the lists until claimed.
            'farms' => ['farms' => Farm::with('owner')->onMap()
                ->withCount([
                    'palms',
                    'palms as taken_count' => fn ($q) => $q->whereIn('status', [PalmStatus::Adopted, PalmStatus::Harvest]),
                    'palms as harvest_count' => fn ($q) => $q->where('status', PalmStatus::Harvest),
                ])
                ->withSum(['adoptions as paid_aed' => fn ($q) => $q->where('payment_status', PaymentStatus::Confirmed)], 'amount_aed')
                ->orderBy('id')->get()],
            'map' => ['map' => MapData::forHome(Farm::onMap()->get()), 'messageCount' => Message::count()],
            'adoptions' => ['adoptions' => Adoption::with('palm.farm', 'adopter')->latest()->limit(50)->get()],
            'people' => ['people' => User::orderByRaw("case role when 'team' then 0 when 'family' then 1 when 'keeper' then 2 else 3 end")
                ->withCount('farms', 'adoptions')->orderBy('name')->get()],
            'requests' => [
                'farmRequests' => $pending,
                'reviewed' => FarmRequest::with('user', 'plot', 'reviewer')->where('status', '!=', FarmRequest::PENDING)
                    ->latest('reviewed_at')->limit(10)->get(),
            ],
        };
        $data['nav'] = DashNav::items($user, ['requests' => $pending->count() ?: null]);

        return view('dashboard.admin', $data);
    }

    private function owner(Request $request, User $user, string $section): View
    {
        $farms = $user->farms()->orderBy('id')->get();
        $farm = $farms->firstWhere('id', $request->integer('farm')) ?? $farms->first();
        $inbox = Conversation::inbox($user);
        $data = ['user' => $user, 'section' => $section, 'farms' => $farms, 'farm' => $farm, 'inbox' => $inbox];

        if ($section === 'claim') {
            $data += [
                'claims' => $user->farmRequests()->with('plot')->get(),
                'plots' => Farm::unclaimedPlots()->orderBy('plot_number')->get(['plot_number', 'lat', 'lng', 'boundary'])
                    ->map(fn (Farm $f) => ['n' => $f->plot_number, 'lat' => $f->lat, 'lng' => $f->lng, 'b' => $f->boundary])->values(),
                'imagery' => config('palm.imagery'),
            ];
        } else {
            $palms = $farm->palms()->with('activeAdoption.adopter')->get();
            $data += [
                'palms' => $palms,
                'pending' => $farm->adoptions()->with('palm', 'plan')->where('payment_status', PaymentStatus::Pending)->latest()->get(),
                'paidAed' => (float) $farm->adoptions()->where('payment_status', PaymentStatus::Confirmed)->sum('amount_aed'),
                'paidCount' => $farm->adoptions()->where('payment_status', PaymentStatus::Confirmed)->count(),
                'map' => MapData::forPalms($palms->each->setRelation('farm', $farm), collect([$farm])),
            ];
        }

        $data['nav'] = DashNav::items($user, [
            'farm' => $farm?->palms()->count(),
            'adoptions' => $farm?->adoptions()->where('payment_status', PaymentStatus::Pending)->count() ?: null,
            'messages' => $inbox->sum('unread') ?: null,
        ]);

        return view('dashboard.owner', $data);
    }

    private function adopter(User $user, string $section): View
    {
        $adoptions = $user->adoptions()->with('palm.farm.owner', 'palm.updates', 'plan')
            ->where('payment_status', '!=', PaymentStatus::Cancelled)->latest()->get();
        $farms = $adoptions->pluck('palm.farm')->unique('id')->values();
        $inbox = Conversation::inbox($user);

        return view('dashboard.adopter', [
            'user' => $user,
            'section' => $section,
            'adoptions' => $adoptions,
            'farms' => $farms,
            'datesKg' => (float) $adoptions->sum(fn (Adoption $a) => $a->plan->dates_kg),
            'inbox' => $inbox,
            'map' => MapData::forPalms(
                Palm::with('farm')->whereIn('farm_id', $farms->pluck('id'))->get(),
                $farms,
                mine: $adoptions->pluck('palm_id')->all(),
            ),
            'nav' => DashNav::items($user, ['palms' => $adoptions->count(), 'messages' => $inbox->sum('unread') ?: null]),
        ]);
    }
}
