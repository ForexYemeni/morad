<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'course_id',
        'creator_id',
        'title',
        'description',
        'duration_minutes',
        'pass_score',
        'max_attempts',
        'is_final',
        'is_published',
        'opens_at',
        'closes_at',
        'total_points',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'pass_score' => 'integer',
            'max_attempts' => 'integer',
            'is_final' => 'boolean',
            'is_published' => 'boolean',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'total_points' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * هل الاختبار متاح الآن زمنياً؟
     */
    public function isOpenNow(): bool
    {
        $now = now();

        if ($this->opens_at && $now->lt($this->opens_at)) {
            return false;
        }

        if ($this->closes_at && $now->gt($this->closes_at)) {
            return false;
        }

        return true;
    }

    /**
     * عدد المحاولات المتبقية لمستخدم.
     */
    public function attemptsLeftFor(User $user): int
    {
        $used = $this->attempts()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'in_progress')
            ->count();

        // المحاولة الجارية لا تُحتسب كمحاولة مستهلكة إلا عند التسليم
        return max(0, $this->max_attempts - $used);
    }

    /**
     * إعادة حساب مجموع نقاط الأسئلة.
     */
    public function recalculateTotalPoints(): void
    {
        $this->update(['total_points' => (int) $this->questions()->sum('points')]);
    }
}
