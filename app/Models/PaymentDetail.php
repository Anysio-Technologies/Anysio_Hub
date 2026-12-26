<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Anysio's own receiving account: where customers of every product pay their subscription invoices.
 * There is one row, edited on Admin > Payment details. Until it is saved, the HUB_BILLING_* values apply.
 */
class PaymentDetail extends Model
{
    use HasUlids;

    /** Private disk; the image is served by PaymentQrController. */
    public const QR_DISK = 'local';

    protected $fillable = ['company', 'bank_name', 'bank_account_name', 'bank_account_no'];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** The saved details, or an unsaved copy of the HUB_BILLING_* values. */
    public static function current(): self
    {
        return static::query()->oldest('id')->first() ?? new self([
            'company' => config('hub.billing.company'),
            'bank_name' => config('hub.billing.bank_name'),
            'bank_account_name' => config('hub.billing.bank_account_name'),
            'bank_account_no' => config('hub.billing.bank_account_no'),
        ]);
    }

    /** Changes with each new image, so browsers never show an old QR from their cache. */
    public function qrUrl(): ?string
    {
        return $this->qr_path
            ? route('payment-details.qr', ['v' => substr(hash('sha256', $this->qr_path), 0, 12)])
            : null;
    }

    /** What products get as `pay_to`. */
    public function toPayload(): array
    {
        return [
            'company' => $this->company,
            'bank_name' => $this->bank_name,
            'bank_account_name' => $this->bank_account_name,
            'bank_account_no' => $this->bank_account_no,
            'qr_url' => $this->qrUrl(),
        ];
    }
}
