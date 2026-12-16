<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    public const ROLE_STUDENT = 'student';

    public const ROLE_BAR = 'bar';

    protected $fillable = ['name', 'email', 'google_id', 'avatar_url', 'role'];

    protected $hidden = ['remember_token'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isBar(): bool
    {
        return $this->role === self::ROLE_BAR;
    }

    public function firstName(): string
    {
        return Str::before($this->name, ' ') ?: $this->name;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? $this->email, 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }
}
