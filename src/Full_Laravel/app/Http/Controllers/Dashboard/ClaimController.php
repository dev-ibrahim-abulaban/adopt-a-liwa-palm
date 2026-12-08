<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\ClaimPlot;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\FarmRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A farm owner claims their plot with proof of ownership; the team opens the proof. */
class ClaimController extends Controller
{
    public function store(Request $request, ClaimPlot $claim): RedirectResponse
    {
        abort_unless($request->user()->role === UserRole::Family, 403);

        $data = $request->validate([
            'plot_number' => ['required', 'integer', 'min:1'],
            'farm_name' => ['required', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:1000'],
            'proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $request = $claim($request->user(), $data, $request->file('proof'));

        return redirect()->route('dashboard', ['section' => 'claim'])
            ->with('status', __('site.claim.sent', ['number' => $request->plot->plot_number]));
    }

    /** The proof file: only the team and the owner who sent it can open it. */
    public function proof(Request $request, FarmRequest $farmRequest): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isTeam() || $farmRequest->user_id === $user->id, 403);
        abort_unless($farmRequest->proof_path && Storage::disk('local')->exists($farmRequest->proof_path), 404);

        return Storage::disk('local')->response($farmRequest->proof_path, $farmRequest->proof_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
