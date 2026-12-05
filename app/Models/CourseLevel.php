<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseLevel extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'position'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'level_id');
    }
}
