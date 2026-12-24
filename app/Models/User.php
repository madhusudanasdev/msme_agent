<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $attributes = ['is_scheme_admin' => false, 'session_version' => 0];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['is_scheme_admin' => 'boolean', 'suspended_at' => 'datetime', 'session_version' => 'integer'];
    }

    public function businessProfile(): HasOne
    {
        return $this->hasOne(BusinessProfile::class);
    }
}
