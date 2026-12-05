<?php

namespace App\Models;

use App\Enums\ExamAttemptStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id',
        'user_id',
        'status',
        'started_at',
        'submitted_at',
        'score',
        'total_points',
        'percentage',
        'passed',
        'answers',
        'grading',
    ];

    protected function casts(): array
    {
        return [
            'status' => ExamAttemptStatus::class,
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'integer',
            'total_points' => 'integer',
            'percentage' => 'integer',
            'passed' => 'boolean',
            'answers' => 'array',
            'grading' => 'array',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * مهلة المحاولة المتبقية بالثواني (0 إذا انتهت).
     */
    public function secondsLeft(): int
    {
        if ($this->status !== ExamAttemptStatus::InProgress) {
            return 0;
        }

        $deadline = $this->started_at->copy()->addMinutes($this->exam->duration_minutes);
        $left = now()->diffInSeconds($deadline, false);

        return max(0, (int) $left);
    }

    /**
     * هل انتهت مهلة المحاولة؟
     */
    public function isExpired(): bool
    {
        return $this->secondsLeft() <= 0;
    }
}
