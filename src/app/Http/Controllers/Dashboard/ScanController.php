<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\ApproveFarmRequest;
use App\Actions\RejectFarmRequest;
use App\Actions\ScanFarm;
use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\FarmRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Farm requests (super admin) and satellite scans (super admin or the farm's owner). */
class ScanController extends Controller
{
    public function approve(Request $request, FarmRequest $farmRequest, ApproveFarmRequest $approve): RedirectResponse
    {
        abort_unless($request->user()->isTeam(), 403);

        $farm = $approve($farmRequest, $request->user());

        return $this->scanAndReport($farm, __('site.dash.requests.approved', ['farm' => $farm->name_en]));
    }

    public function reject(Request $request, FarmRequest $farmRequest, RejectFarmRequest $reject): RedirectResponse
    {
        abort_unless($request->user()->isTeam(), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $reject($farmRequest, $request->user(), $data['reason']);

        return back()->with('status', __('site.dash.requests.rejected', ['farm' => $farmRequest->farm_name]));
    }

    public function scan(Request $request, Farm $farm): RedirectResponse
    {
        $this->authorizeFarm($request, $farm);

        return $this->scanAndReport($farm);
    }

    public function preview(Request $request, Farm $farm): BinaryFileResponse
    {
        $this->authorizeFarm($request, $farm);
        $path = storage_path("app/scans/farm-{$farm->id}.png");
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Cache-Control' => 'no-store']);
    }

    private function scanAndReport(Farm $farm, string $prefix = ''): RedirectResponse
    {
        try {
            $r = ScanFarm::make()($farm);
            $message = trim($prefix.' '.__('site.dash.scan.done', ['found' => $r['found'], 'added' => $r['added'], 'removed' => $r['removed']]));

            return back()->with('status', $message);
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', $prefix)->withErrors(['scan' => __('site.dash.scan.failed', ['reason' => $e->getMessage()])]);
        }
    }

    private function authorizeFarm(Request $request, Farm $farm): void
    {
        $user = $request->user();
        abort_unless($user->isTeam() || $farm->owner_id === $user->id, 403);
    }
}
