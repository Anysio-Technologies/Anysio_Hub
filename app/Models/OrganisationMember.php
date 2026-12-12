<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\Pivot;

class OrganisationMember extends Pivot
{
    use HasUlids;

    public const ROLE_OWNER = 'owner';
    public const ROLE_MEMBER = 'member';

    protected $table = 'organisation_user';

    public $incrementing = false;

    protected $keyType = 'string';
}
