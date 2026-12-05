<?php

namespace App\Models;

use App\Enums\ExamQuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamQuestion extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'exam_id',
        'type',
        'question',
        'options',
        'correct_answer',
        'points',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'type' => ExamQuestionType::class,
            'options' => 'array',
            'points' => 'integer',
            'position' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * هل إجابة الطالب صحيحة؟ (مقارنة تطبيعية)
     */
    public function isCorrect(?string $answer): bool
    {
        if ($answer === null || trim($answer) === '') {
            return false;
        }

        $given = $this->normalize($answer);
        $expected = $this->normalize($this->correct_answer);

        return $given === $expected;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        // إزالة التشكيل (الحركات)
        $value = preg_replace('/[\\x{064B}-\\x{065F}\\x{0670}]/u', '', $value);
        // تطبيع الهمزات والفروقات الشائعة
        $value = str_replace(['أ', 'إ', 'آ'], 'ا', $value);
        $value = str_replace(['ة'], 'ه', $value);
        $value = str_replace(['ى'], 'ي', $value);
        // إزالة التطويل
        $value = str_replace(['ـ'], '', $value);
        $value = preg_replace('/\\s+/', ' ', $value);

        return $value;
    }
}
