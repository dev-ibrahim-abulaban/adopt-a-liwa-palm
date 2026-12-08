<?php

namespace App\Actions;

use App\Models\Farm;
use App\Models\FarmRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A farm owner claims a plot found by satellite, with proof of ownership.
 * The proof goes to the private disk; the super admin reviews the claim.
 * One plot is never claimed by two owners at once, and an owner has at
 * most one claim waiting.
 */
class ClaimPlot
{
    public const PROOF_DIR = 'proofs';

    /** @param array{plot_number: int, farm_name: string, area: ?string, note: ?string} $data */
    public function __invoke(User $user, array $data, UploadedFile $proof): FarmRequest
    {
        return DB::transaction(function () use ($user, $data, $proof) {
            $plot = Farm::unclaimedPlots()->where('plot_number', $data['plot_number'])->lockForUpdate()->first();
            if (! $plot) {
                throw ValidationException::withMessages(['plot_number' => __('site.plots.not_found')]);
            }
            if (FarmRequest::where('plot_id', $plot->id)->where('status', FarmRequest::PENDING)->exists()) {
                throw ValidationException::withMessages(['plot_number' => __('site.claim.plot_pending')]);
            }
            if ($user->farmRequests()->where('status', FarmRequest::PENDING)->exists()) {
                throw ValidationException::withMessages(['plot_number' => __('site.claim.already_pending')]);
            }

            $path = $proof->store(self::PROOF_DIR.'/'.$user->id, 'local');

            return FarmRequest::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'farm_name' => $data['farm_name'],
                'area' => $data['area'] ?? null,
                'note' => $data['note'] ?? null,
                'plot_id' => $plot->id,
                'boundary' => $plot->boundary,
                'proof_path' => $path,
                'proof_name' => mb_substr($proof->getClientOriginalName(), 0, 200),
                'status' => FarmRequest::PENDING,
            ]);
        });
    }
}
