<?php

namespace App\Models;

use App\Services\Demo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** What is stored for people who only log in with Google. No password matches it. */
    public const NO_PASSWORD = 'none';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password_hash', 'totp_secret', 'recovery_codes'];

    protected $casts = ['recovery_codes' => 'array'];

    protected $authPasswordName = 'password_hash';

    protected $rememberTokenName = '';

    /** @return BelongsToMany<Company, $this> */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'memberships')->withPivot('role');
    }

    public function isDemo(): bool
    {
        return $this->email === Demo::EMAIL;
    }

    public function hasPassword(): bool
    {
        return Hash::isHashed($this->password_hash);
    }
}
