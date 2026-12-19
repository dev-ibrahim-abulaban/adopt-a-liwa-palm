<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\AdoptForPerson;
use App\Actions\Conversation;
use App\Enums\PalmStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Palm;
use App\Models\Plan;
use App\Models\User;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'plans' => $palm->status === PalmStatus::Available ? Plan::active()->where('farm_id', $palm->farm_id)->orderBy('price_aed')->get() : collect(),
        ]);
    }

    /** Adopter accounts by name, email or phone, to give a palm to one of them. */
    public function adopters(Request $request): JsonResponse
    {
        $this->onlyFor($request->user(), UserRole::Team, UserRole::Family);
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['people' => []]);
        }

        return response()->json(['people' => User::where('role', UserRole::Adopter)
            ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
            ->orderBy('name')->limit(8)->get(['id', 'name', 'email', 'phone'])]);
    }

    /** Marks an available palm as adopted (or reserved, until paid) by a chosen person. */
    public function adopt(Request $request, Palm $palm, AdoptForPerson $adopt): JsonResponse|RedirectResponse
    {
        $this->authorizeFarm($request->user(), $palm->farm);
        $data = $request->validate([
            'adopter_id' => ['nullable', 'integer'],
            'visitor_name' => ['nullable', 'string', 'max:120'],
            'visitor_phone' => ['nullable', 'string', 'max:40'],
            'visitor_email' => ['nullable', 'email', 'max:200'],
            'gift_for' => ['nullable', 'string', 'max:120'],
            'plan_id' => ['required', 'integer'],
            'amount_aed' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid' => ['boolean'],
        ]);
        $adoption = $adopt($palm, [...$data, 'paid' => $request->boolean('paid')], $request->user());

        return $this->done($request, __('site.adopt_for.done', ['palm' => $palm->label(), 'name' => $adoption->visitor_name]), $palm,
            fn () => redirect()->route('dashboard', ['section' => 'farm', 'farm' => $palm->farm_id]));
    }
}
