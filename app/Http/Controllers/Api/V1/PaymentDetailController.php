<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PaymentDetail;
use Illuminate\Http\JsonResponse;

class PaymentDetailController extends Controller
{
    /** Where customers pay their subscription invoices, for a product's own payment page. */
    public function __invoke(): JsonResponse
    {
        return response()->json(['pay_to' => PaymentDetail::current()->toPayload()]);
    }
}
