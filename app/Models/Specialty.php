<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Specialty extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Specialty $specialty): void {
            if (blank($specialty->slug)) {
                $specialty->slug = Str::slug($specialty->name) ?: 'specialty-'.uniqid();
            }
        });
    }

    protected $fillable = ['name', 'slug', 'description', 'image', 'status'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
