<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Conversation;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Palm;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One palm's card on the "My farm" map: its details, adoption, keeper
 * updates, chat and QR code, with every action for that palm. The page
 * loads it when a palm is tapped and again after each change.
 */
class FarmPalmController extends Controller
{
    use ManagesFarms;

    public function __invoke(Request $request, Palm $palm): View
    {
        $user = $request->user();
        $this->authorizeFarm($user, $palm->farm);
        $palm->load('activeAdoption.adopter', 'activeAdoption.plan');
        $adoption = $palm->activeAdoption;

        $chat = null;
        if ($adoption?->adopter && Conversation::allows($user, $palm->farm, $adoption->adopter)) {
            $chat = Conversation::messages($palm->farm, $adoption->adopter)->latest('id')->limit(4)->get()
                ->reverse()->values()->map(fn (Message $m) => $m->toChat($user));
        }

        $url = rtrim(config('palm.public_url'), '/').'/'.config('palm.qr_locale', 'ar').'/palms/'.$palm->slug;

        return view('dashboard._palm-card', [
            'palm' => $palm,
            'farm' => $palm->farm,
            'adoption' => $adoption,
            'updates' => $palm->updates()->with('author')->limit(5)->get(),
            'chat' => $chat,
            'qr' => (new QRCode(new QROptions(['outputBase64' => true, 'scale' => 8])))->render($url),
            'qrUrl' => $url,
        ]);
    }
}
