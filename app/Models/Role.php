<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['slug', 'name', 'description'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function hasPermission(string $slug): bool
    {
        return $this->permissions->contains('slug', $slug);
    }

    /**
     * مسار لوحة الدور — يُستخدم في التوجيه بعد تسجيل الدخول.
     */
    public function panelPath(): string
    {
        return match ($this->slug) {
            'admin' => 'admin',
            'instructor' => 'instructor',
            'student' => 'student',
            default => 'login',
        };
    }
}
