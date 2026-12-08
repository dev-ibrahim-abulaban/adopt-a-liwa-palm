<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Conversation;
use App\Actions\SendMessage;
use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The owner-adopter chat: new messages are fetched every few seconds. */
class ChatController extends Controller
{
    public function index(Request $request, Farm $farm, User $adopter): JsonResponse
    {
        $user = $request->user();
        abort_unless(Conversation::allows($user, $farm, $adopter), 403);

        Conversation::markRead($farm, $adopter, $user);

        return response()->json([
            'messages' => Conversation::messages($farm, $adopter)
                ->where('id', '>', $request->integer('after'))
                ->orderBy('id')->limit(100)->get()
                ->map(fn (Message $m) => $this->present($m, $user)),
        ]);
    }

    public function store(Request $request, Farm $farm, User $adopter, SendMessage $send): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless(Conversation::allows($user, $farm, $adopter), 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = $send($farm, $adopter, $user, $data['body']);

        return $request->expectsJson()
            ? response()->json(['message' => $this->present($message, $user)], 201)
            : back();
    }

    /** @return array<string, mixed> */
    private function present(Message $message, User $viewer): array
    {
        $chat = $message->toChat($viewer);

        return [...$chat, 'html' => view('dashboard._message', ['m' => $chat])->render()];
    }
}
