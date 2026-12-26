<?php

namespace App\Http\Controllers;

use App\Models\PaymentDetail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The DuitNow QR customers scan to pay. Public, because products show it on their own payment pages. */
class PaymentQrController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $path = PaymentDetail::current()->qr_path;
        $disk = Storage::disk(PaymentDetail::QR_DISK);
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'public, max-age=300', 'X-Content-Type-Options' => 'nosniff']);
    }
}
