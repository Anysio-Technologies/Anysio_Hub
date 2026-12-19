<?php

namespace App\Support;

/**
 * Links that open a WhatsApp chat with the Anysio team (config hub.whatsapp), with a message ready to send.
 */
class WhatsApp
{
    public static function link(?string $text = null): ?string
    {
        $number = preg_replace('/\D/', '', (string) config('hub.whatsapp'));

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.$number.($text !== null && $text !== '' ? '?text='.rawurlencode($text) : '');
    }
}
