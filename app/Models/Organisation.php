<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Organisation extends Model
{
    use HasUlids;

    protected $fillable = [
        'name', 'logo_path', 'ssm_old_number', 'ssm_new_number', 'ssm_cert_path', 'address', 'phone', 'email',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(OrganisationMember::class)
            ->withPivot(['id', 'role'])
            ->withTimestamps();
    }
}
