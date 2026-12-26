<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Who used which package code, for which subscription, and from where. */
class PlanCodeRedemption extends Model
{
    use HasUlids;

    protected $fillable = ['plan_code_id', 'plan_id', 'user_id', 'subscription_id', 'code', 'ip_address'];

    public function planCode(): BelongsTo
    {
        return $this->belongsTo(PlanCode::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
