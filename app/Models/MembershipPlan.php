<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPlan extends Model
{
    protected $fillable = ['nama', 'harga', 'durasi_hari'];

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }
}
