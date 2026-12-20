<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A plan's price in one country, in that country's currency and its smallest unit (see App\Support\Money). */
class PlanPrice extends Model
{
    use HasUlids;

    /** The price for countries without their own. */
    public const ANY_COUNTRY = '*';

    protected $fillable = ['plan_id', 'country', 'currency', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
