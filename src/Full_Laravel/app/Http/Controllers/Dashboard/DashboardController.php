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
use App\Support\IncomeReport;
use App\Support\MapData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One dashboard, three views: the super admin sees everything, a farm owner
 * runs their own farm, and an adopter follows their palms.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        return match ($user->role) {
            UserRole::Team => $this->admin($user),
            UserRole::Family => $this->owner($request, $user),
            UserRole::Adopter => $this->adopter($request, $user),
            default => redirect('/admin'),
        };
    }

    private function admin(User $user): View
    {
        // Farms with an owner or drawn by hand; plots found by satellite wait on the map until claimed.
        $farms = Farm::with('owner')
            ->where(fn ($q) => $q->whereNull('plot_number')->orWhereNotNull('owner_id'))
            ->withCount([
                'palms',
                'palms as taken_count' => fn ($q) => $q->whereIn('status', [PalmStatus::Adopted, PalmStatus::Harvest]),
                'palms as harvest_count' => fn ($q) => $q->where('status', PalmStatus::Harvest),
            ])
            ->withSum(['adoptions as paid_aed' => fn ($q) => $q->where('payment_status', PaymentStatus::Confirmed)], 'amount_aed')
            ->orderBy('id')->get();

        $statusCounts = Palm::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('dashboard.admin', [
            'user' => $user,
            'farms' => $farms,
            'statusCounts' => $statusCounts,
            'palmCount' => $statusCounts->sum(),
            'adopterCount' => Adoption::where('payment_status', '!=', PaymentStatus::Cancelled)
                ->selectRaw('count(distinct coalesce(cast(adopter_id as text), visitor_name)) as n')->value('n'),
            'income' => IncomeReport::make(),
            'adoptions' => Adoption::with('palm.farm', 'adopter')->latest()->limit(8)->get(),
            'people' => User::orderByRaw("case role when 'team' then 0 when 'family' then 1 when 'keeper' then 2 else 3 end")
                ->withCount('farms', 'adoptions')->orderBy('name')->get(),
            'messageCount' => Message::count(),
            'farmRequests' => FarmRequest::where('status', FarmRequest::PENDING)->oldest()->get(),
            'map' => MapData::forHome(Farm::all()),
        ]);
    }

    private function owner(Request $request, User $user): View
    {
        $farms = $user->farms()->orderBy('id')->get();
        $farm = $farms->firstWhere('id', $request->integer('farm')) ?? $farms->first();
        abort_if($farm === null, 403, __('site.dash.no_farm'));

        $palms = $farm->palms()->with('activeAdoption.adopter')->get();
        $inbox = Conversation::inbox($user);

        return view('dashboard.owner', [
            'user' => $user,
            'farms' => $farms,
            'farm' => $farm,
            'palms' => $palms,
            'pending' => $farm->adoptions()->with('palm', 'plan')->where('payment_status', PaymentStatus::Pending)->latest()->get(),
            'paidAed' => (float) $farm->adoptions()->where('payment_status', PaymentStatus::Confirmed)->sum('amount_aed'),
            'paidCount' => $farm->adoptions()->where('payment_status', PaymentStatus::Confirmed)->count(),
            'inbox' => $inbox,
            'map' => [
                ...MapData::forPalms($palms->each->setRelation('farm', $farm), collect([$farm])),
                'focusBoundary' => true,
                'review' => [
                    'add' => route('dashboard.review.add', $farm),
                    'hide' => route('dashboard.review.hide', '__PALM__'),
                ],
            ],
        ]);
    }

    private function adopter(Request $request, User $user): View
    {
        $adoptions = $user->adoptions()->with('palm.farm.owner', 'palm.updates', 'plan')
            ->where('payment_status', '!=', PaymentStatus::Cancelled)->latest()->get();
        $farms = $adoptions->pluck('palm.farm')->unique('id')->values();
        $farm = $farms->firstWhere('id', $request->integer('farm')) ?? $farms->first();

        return view('dashboard.adopter', [
            'user' => $user,
            'adoptions' => $adoptions,
            'farms' => $farms,
            'farm' => $farm,
            'datesKg' => (float) $adoptions->sum(fn (Adoption $a) => $a->plan->dates_kg),
            'inbox' => Conversation::inbox($user),
            'map' => MapData::forPalms(
                Palm::with('farm')->whereIn('farm_id', $farms->pluck('id'))->get(),
                $farms,
                mine: $adoptions->pluck('palm_id')->all(),
            ),
        ]);
    }
}
