<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Course extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Course $course): void {
            if (blank($course->slug)) {
                $base = Str::slug($course->title) ?: 'course';
                $slug = $base;
                $i = 1;
                while (static::withoutTrashed()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $course->slug = $slug;
            }
        });
    }

    protected $fillable = [
        'title', 'slug', 'short_description', 'detailed_description', 'cover_image',
        'specialty_id', 'level_id', 'instructor_id', 'hours', 'type', 'price',
        'requirements', 'objectives', 'outcomes', 'status', 'enrollment_open', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => CourseType::class,
            'status' => CourseStatus::class,
            'requirements' => 'array',
            'objectives' => 'array',
            'outcomes' => 'array',
            'price' => 'decimal:2',
            'enrollment_open' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(CourseLevel::class, 'level_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function additionalInstructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructors')->withTimestamps();
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class, 'course_id')->orderBy('position');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** هل الدورة مدفوعة فعلياً؟ */
    public function requiresPayment(): bool
    {
        return $this->type === \App\Enums\CourseType::Paid
            && (float) $this->price > 0;
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    public function isFree(): bool
    {
        return $this->type === CourseType::Free;
    }

    /**
     * Are all required fields present for publishing?
     */
    public function isReadyToPublish(): bool
    {
        return filled($this->title)
            && filled($this->short_description)
            && filled($this->detailed_description)
            && filled($this->specialty_id)
            && filled($this->level_id)
            && filled($this->instructor_id)
            && $this->hours > 0;
    }

    public function scopePublished($query)
    {
        return $query->where('status', CourseStatus::Published);
    }

    public function exams(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
