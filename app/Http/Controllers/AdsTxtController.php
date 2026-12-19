<?php

namespace App\Http\Controllers;

use App\Support\AdSense;
use Illuminate\Http\Response;

class AdsTxtController extends Controller
{
    /** /ads.txt, built from the AdSense settings so it never goes stale. Not found while ads are off. */
    public function __invoke(): Response
    {
        $body = AdSense::adsTxt();

        abort_if($body === null, 404);

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
