<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;

/**
 * The dashboard sidebar for each role. Every item is its own screen:
 * /{locale}/dashboard/{section}, except messages, which has its own page.
 */
class DashNav
{
    /** @return list<string> */
    public static function sections(User $user): array
    {
        return array_values(array_filter(array_map(fn ($item) => $item[0], self::items($user)), fn ($id) => ! str_contains($id, '/')));
    }

    /**
     * @param  array<string, int|null>  $counts  badge per section
     * @return list<array{0: string, 1: string, 2: int|null}>
     */
    public static function items(User $user, array $counts = []): array
    {
        $messages = [route('dashboard.messages'), __('site.dash.nav.messages'), $counts['messages'] ?? null];
        $item = fn (string $id, string $label) => [$id, $label, $counts[$id] ?? null];

        return match ($user->role) {
            UserRole::Team => [
                $item('overview', __('site.dash.nav.overview')),
                $item('farms', __('site.dash.nav.farms')),
                $item('map', __('site.dash.nav.map')),
                $item('adoptions', __('site.dash.nav.adoptions')),
                $item('people', __('site.dash.nav.people')),
                $item('requests', __('site.dash.nav.plot_requests')),
            ],
            UserRole::Family => $user->farms()->exists()
                ? [
                    $item('overview', __('site.dash.nav.overview')),
                    $item('farm', __('site.dash.nav.farm')),
                    $item('adoptions', __('site.dash.nav.requests')),
                    $messages,
                    $item('claim', __('site.dash.nav.claim')),
                ]
                : [$item('claim', __('site.dash.nav.claim')), $messages],
            default => [
                $item('palms', __('site.dash.nav.overview_adopter')),
                $item('map', __('site.dash.nav.on_map')),
                $messages,
            ],
        };
    }
}
