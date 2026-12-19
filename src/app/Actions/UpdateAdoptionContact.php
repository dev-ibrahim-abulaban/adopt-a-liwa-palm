<?php

namespace App\Actions;

use App\Models\Adoption;

/** Corrects the visitor's name and contact on a request. Payment and palm stay as they are. */
class UpdateAdoptionContact
{
    /** @param array{visitor_name: string, gift_for: ?string, visitor_phone: ?string, visitor_email: ?string} $data */
    public function __invoke(Adoption $adoption, array $data): void
    {
        $adoption->update([
            'visitor_name' => $data['visitor_name'],
            'gift_for' => $data['gift_for'] ?? null,
            'visitor_phone' => $data['visitor_phone'] ?? null,
            'visitor_email' => $data['visitor_email'] ?? null,
        ]);
    }
}
