<?php

namespace App\Services;

/**
 * Signs webhook bodies as `t=<unix time>,v1=<hex HMAC-SHA256 of "t.body">`, checked by products.
 */
class WebhookSigner
{
    public const HEADER = 'X-Anysio-Signature';

    public function sign(string $body, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }
}
