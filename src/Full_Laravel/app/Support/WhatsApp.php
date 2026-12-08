<?php

namespace App\Support;

use App\Models\Adoption;

/** WhatsApp click-to-chat links: they open the family's own WhatsApp, so no API account is needed. */
class WhatsApp
{
    public static function link(string $phone, string $text): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '05')) {
            $digits = '971'.substr($digits, 1); // UAE mobile written locally
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }

    public static function adoptionMessage(Adoption $adoption): string
    {
        $url = route('adoptions.show', ['locale' => $adoption->locale, 'adoption' => $adoption]);

        return $adoption->locale === 'ar'
            ? "مرحبًا {$adoption->displayName()}، شكرًا لتبنّي نخلة في ليوا. صفحة نخلتك: {$url}"
            : "Hello {$adoption->displayName()}, thank you for adopting a palm in Liwa. Your palm's page: {$url}";
    }
}
