<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Conversation;
use App\Enums\PalmStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Adoption;
use App\Models\Farm;
use App\Models\Message;
use App\Models\Palm;
use App\Models\User;
use App\Support\IncomeReport;
use App\Support\MapData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $farms = Farm::with('owner')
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
            'map' => MapData::forPalms(Palm::with('farm')->get(), Farm::all()),
        ]);
    }

    private function owner(Request $request, User $user): View
    {
        $farms = $user->farms()->orderBy('id')->get();
        $farm = $farms->firstWhere('id', $request->integer('farm')) ?? $farms->first();
        abort_if($farm === null, 403, __('site.dash.no_farm'));

        $palms = $farm->palms()->with('activeAdoption.adopter')->get();
        $adopters = User::whereHas('adoptions', fn ($q) => $q->whereHas('palm', fn ($p) => $p->where('farm_id', $farm->id)))
            ->withCount(['adoptions' => fn ($q) => $q->whereHas('palm', fn ($p) => $p->where('farm_id', $farm->id))])
            ->orderBy('name')->get();
        $unread = Message::where('farm_id', $farm->id)->whereNull('read_at')->where('sender_id', '!=', $user->id)
            ->selectRaw('adopter_id, count(*) as n')->groupBy('adopter_id')->pluck('n', 'adopter_id');
        $chatWith = $adopters->firstWhere('id', $request->integer('chat')) ?? $adopters->first();

        return view('dashboard.owner', [
            'user' => $user,
            'farms' => $farms,
            'farm' => $farm,
            'palms' => $palms,
            'pending' => $farm->adoptions()->with('palm', 'plan')->where('payment_status', PaymentStatus::Pending)->latest()->get(),
            'paidAed' => (float) $farm->adoptions()->where('payment_status', PaymentStatus::Confirmed)->sum('amount_aed'),
            'paidCount' => $farm->adoptions()->where('payment_status', PaymentStatus::Confirmed)->count(),
            'adopters' => $adopters,
            'unread' => $unread,
            'chat' => $chatWith ? $this->chat($farm, $chatWith, $user) : null,
            'map' => MapData::forPalms($palms->each->setRelation('farm', $farm), collect([$farm])),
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
            'chat' => $farm ? $this->chat($farm, $user, $user) : null,
            'unread' => Message::where('adopter_id', $user->id)->whereNull('read_at')->where('sender_id', '!=', $user->id)
                ->selectRaw('farm_id, count(*) as n')->groupBy('farm_id')->pluck('n', 'farm_id'),
            'map' => MapData::forPalms(
                Palm::with('farm')->whereIn('farm_id', $farms->pluck('id'))->get(),
                $farms,
                mine: $adoptions->pluck('palm_id')->all(),
            ),
        ]);
    }

    /** @return array{farm: Farm, adopter: User, messages: Collection<int, array<string, mixed>>} */
    private function chat(Farm $farm, User $adopter, User $viewer): array
    {
        Conversation::markRead($farm, $adopter, $viewer);

        return [
            'farm' => $farm,
            'adopter' => $adopter,
            'messages' => Conversation::messages($farm, $adopter)->orderBy('id')->get()->map->toChat($viewer),
        ];
    }
}
