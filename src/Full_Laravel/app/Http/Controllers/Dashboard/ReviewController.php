<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\ReviewPalms;
use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\Palm;
use App\Support\MapData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The farm owner (or the team) checks the satellite dots on a farm. */
class ReviewController extends Controller
{
    public function add(Request $request, Farm $farm, ReviewPalms $review): JsonResponse
    {
        $this->authorizeFarm($request, $farm);
        $data = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);

        $palm = $review->add($farm, (float) $data['lat'], (float) $data['lng']);

        return response()->json([
            'palm' => MapData::palms(collect([$palm->setRelation('farm', $farm)]))->first(),
            'message' => __('site.dash.review.added', ['code' => $palm->code]),
        ], 201);
    }

    public function hide(Request $request, Palm $palm, ReviewPalms $review): JsonResponse
    {
        $this->authorizeFarm($request, $palm->farm);
        $review->hide($palm);

        return response()->json(['message' => __('site.dash.review.removed', ['code' => $palm->code])]);
    }

    public function confirm(Request $request, Farm $farm, ReviewPalms $review): RedirectResponse
    {
        $this->authorizeFarm($request, $farm);
        $review->confirm($farm);

        return back()->with('status', __('site.dash.review.confirmed', ['count' => $farm->palms()->count()]));
    }

    private function authorizeFarm(Request $request, Farm $farm): void
    {
        $user = $request->user();
        abort_unless($user->isTeam() || $farm->owner_id === $user->id, 403);
    }
}
