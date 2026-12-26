<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** Something that identifies a business (see App\Support\TrialIdentifier) and the account that used it first. */
class TrialClaim extends Model
{
    use HasUlids;

    protected $fillable = ['product_id', 'type', 'value_hash', 'user_id', 'subscription_id'];
}
