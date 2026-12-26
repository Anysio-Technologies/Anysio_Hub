<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentDetailRequest;
use App\Models\PaymentDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** The bank account and DuitNow QR customers pay into (see PaymentDetail). */
class PaymentDetailController extends Controller
{
    public function edit(): View
    {
        return view('admin.payment-details.edit', ['details' => PaymentDetail::current()->load('editor')]);
    }

    public function update(PaymentDetailRequest $request): RedirectResponse
    {
        $disk = Storage::disk(PaymentDetail::QR_DISK);
        $details = PaymentDetail::current();
        $oldQr = $details->qr_path;

        $details->fill($request->safe()->only(['company', 'bank_name', 'bank_account_name', 'bank_account_no']));
        if ($request->hasFile('qr')) {
            $details->qr_path = $request->file('qr')->store('payment-qr', PaymentDetail::QR_DISK);
        } elseif ($request->boolean('remove_qr')) {
            $details->qr_path = null;
        }
        $details->updated_by = $request->user()->id;
        $details->save();

        if ($oldQr && $oldQr !== $details->qr_path) {
            $disk->delete($oldQr);
        }

        return back()->with('success', 'Payment details saved. Products show them within 10 minutes.');
    }
}
