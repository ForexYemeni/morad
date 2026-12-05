<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CourseLevel extends Model
{
    protected static function booted(): void
    {
        static::creating(function (CourseLevel $level): void {
            if (blank($level->slug)) {
                $level->slug = Str::slug($level->name) ?: 'level-'.uniqid();
            }
        });
    }
    protected $fillable = ['name', 'slug', 'description', 'position'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'level_id');
    }
}
