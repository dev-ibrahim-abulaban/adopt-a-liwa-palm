<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Farm;
use App\Models\FarmRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The super admin approves a farm owner's request: the owner gets an
 * account, the plot they picked becomes theirs (or a farm is created with
 * the boundary they drew), and a starting
 * plan the owner can change. The satellite scan runs right after.
 */
class ApproveFarmRequest
{
    public function __invoke(FarmRequest $request, User $by): Farm
    {
        if ($request->status !== FarmRequest::PENDING) {
            throw ValidationException::withMessages(['request' => __('site.register.already_reviewed')]);
        }
        // A claim from the dashboard already has its account; an old sign-up request gets one now.
        if (! $request->user_id && User::where('email', $request->email)->exists()) {
            throw ValidationException::withMessages(['request' => __('site.register.email_taken')]);
        }

        return DB::transaction(function () use ($request, $by) {
            $plot = $request->plot_id ? Farm::lockForUpdate()->find($request->plot_id) : null;
            if ($request->plot_id && (! $plot || $plot->owner_id !== null)) {
                throw ValidationException::withMessages(['request' => __('site.plots.claimed')]);
            }

            $owner = $request->user;
            if (! $owner) {
                $owner = new User(['name' => $request->name, 'email' => $request->email, 'phone' => $request->phone, 'role' => UserRole::Family]);
                // Already hashed when the owner sent the request.
                $owner->forceFill(['password' => $request->getRawOriginal('password')])->save();
            }

            [$lat, $lng] = $request->centre();
            if ($plot) {
                // The owner claims the plot found by satellite: it keeps its number and palms.
                $plot->update([
                    'owner_id' => $owner->id,
                    'claimed_at' => now(),
                    'name_en' => $request->farm_name,
                    'name_ar' => $request->farm_name,
                    'location' => trim(($request->area ? $request->area.', ' : '').'Liwa, Al Dhafra, Abu Dhabi'),
                    'is_sample' => false,
                ]);
            }
            $farm = $plot ?? Farm::create([
                'owner_id' => $owner->id,
                'slug' => Str::slug($request->farm_name).'-'.Str::lower(Str::random(4)),
                'name_en' => $request->farm_name,
                'name_ar' => $request->farm_name,
                'location' => trim(($request->area ? $request->area.', ' : '').'Liwa, Al Dhafra, Abu Dhabi'),
                'lat' => round($lat, 7),
                'lng' => round($lng, 7),
                'boundary' => $request->boundary,
                'is_sample' => false,
            ]);
            $farm->plans()->create([
                'name_en' => 'One season',
                'name_ar' => 'موسم واحد',
                'description_en' => 'One season with the palm, its dates and the July harvest invitation.',
                'description_ar' => 'موسم كامل مع النخلة وتمرها ودعوة لحصاد يوليو.',
                'price_aed' => config('palm.default_plan.price_aed'),
                'dates_kg' => config('palm.default_plan.dates_kg'),
                'active' => true,
            ]);

            $request->update(['status' => FarmRequest::APPROVED, 'farm_id' => $farm->id, 'reviewed_by' => $by->id, 'reviewed_at' => now()]);

            return $farm;
        });
    }
}
