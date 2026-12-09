<?php

namespace App\Support;

use App\Actions\Conversation;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Adoption;
use App\Models\FarmRequest;
use App\Models\User;

/**
 * The dashboard sidebar for each role. Every item is its own screen:
 * /{locale}/dashboard/{section} for the overview screens, and its own
 * route for the screens that add, change and remove data.
 */
class DashNav
{
    /** The overview screens DashboardController draws for this user. @return list<string> */
    public static function sections(User $user): array
    {
        return array_values(array_filter(array_map(fn ($item) => $item[0], self::items($user)), fn ($id) => ! str_contains($id, '/')));
    }

    /** Badge numbers for the sidebar. @return array<string, int|null> */
    public static function counts(User $user): array
    {
        return match ($user->role) {
            UserRole::Team => [
                'requests' => FarmRequest::where('status', FarmRequest::PENDING)->count() ?: null,
                'adoptions' => Adoption::where('payment_status', PaymentStatus::Pending)->count() ?: null,
            ],
            UserRole::Family => [
                'adoptions' => Adoption::where('payment_status', PaymentStatus::Pending)
                    ->whereHas('palm.farm', fn ($q) => $q->where('owner_id', $user->id))->count() ?: null,
                'messages' => Conversation::inbox($user)->sum('unread') ?: null,
            ],
            UserRole::Adopter => ['messages' => Conversation::inbox($user)->sum('unread') ?: null],
            default => [],
        };
    }

    /**
     * @param  array<string, int|null>  $counts  badge per item
     * @return list<array{0: string, 1: string, 2: int|null}>
     */
    public static function items(User $user, array $counts = []): array
    {
        $item = fn (string $id, string $label) => [$id, $label, $counts[$id] ?? null];
        $link = fn (string $route, string $key, string $label) => [route($route), $label, $counts[$key] ?? null];
        $messages = $link('dashboard.messages', 'messages', __('site.dash.nav.messages'));

        return match ($user->role) {
            UserRole::Team => [
                $item('overview', __('site.dash.nav.overview')),
                $link('dashboard.farms.index', 'farms', __('site.manage.nav.farms')),
                $link('dashboard.palms.index', 'palms', __('site.manage.nav.palms')),
                $link('dashboard.plans.index', 'plans', __('site.manage.nav.plans')),
                $link('dashboard.adoptions.index', 'adoptions', __('site.manage.nav.adoptions')),
                $link('dashboard.updates.index', 'updates', __('site.manage.nav.updates')),
                $link('dashboard.harvest.index', 'harvest', __('site.manage.nav.harvest')),
                $link('dashboard.people.index', 'people', __('site.manage.nav.people')),
                $item('requests', __('site.dash.nav.plot_requests')),
                $item('map', __('site.dash.nav.map')),
            ],
            UserRole::Family => $user->farms()->exists()
                ? [
                    $item('overview', __('site.dash.nav.overview')),
                    $item('farm', __('site.dash.nav.farm')),
                    $link('dashboard.palms.index', 'palms', __('site.manage.nav.palms')),
                    $link('dashboard.plans.index', 'plans', __('site.manage.nav.plans')),
                    $link('dashboard.adoptions.index', 'adoptions', __('site.manage.nav.adoptions')),
                    $link('dashboard.updates.index', 'updates', __('site.manage.nav.updates')),
                    $link('dashboard.harvest.index', 'harvest', __('site.manage.nav.harvest')),
                    $messages,
                    $item('claim', __('site.dash.nav.claim')),
                ]
                : [$item('claim', __('site.dash.nav.claim')), $messages],
            UserRole::Keeper => [
                $link('dashboard.updates.index', 'updates', __('site.manage.nav.updates')),
            ],
            default => [
                $item('my-palms', __('site.dash.nav.overview_adopter')),
                $item('stats', __('site.dash.nav.stats')),
                $item('map', __('site.dash.nav.on_map')),
                $messages,
            ],
        };
    }
}
