<?php

namespace App\Actions;

use App\Models\Farm;
use App\Models\Message;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/** A message in the conversation between a farm and one of its adopters. */
class SendMessage
{
    public function __invoke(Farm $farm, User $adopter, User $sender, string $body): Message
    {
        if (! Conversation::allows($sender, $farm, $adopter)) {
            throw new AuthorizationException;
        }

        return Message::create([
            'farm_id' => $farm->id,
            'adopter_id' => $adopter->id,
            'sender_id' => $sender->id,
            'kind' => Message::KIND_TEXT,
            'body' => trim($body),
        ]);
    }
}
