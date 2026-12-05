<?php

namespace App\Services;

use App\Enums\ExamAttemptStatus;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\User;

/**
 * خدمة تصحيح الاختبارات تلقائياً.
 */
class ExamGradingService
{
    /**
     * تصحيح محاولة كاملة وحفظ النتيجة.
     *
     * @return array{score:int, total:int, percentage:int, passed:bool, grading:array}
     */
    public function grade(ExamAttempt $attempt): array
    {
        $exam = $attempt->exam;
        $answers = $attempt->answers ?? [];
        $grading = [];
        $score = 0;
        $total = 0;

        foreach ($exam->questions as $question) {
            /** @var ExamQuestion $question */
            $total += $question->points;
            $given = $answers[$question->id] ?? null;
            $correct = $question->isCorrect(is_string($given) ? $given : null);
            $awarded = $correct ? $question->points : 0;
            $score += $awarded;

            $grading[$question->id] = [
                'awarded' => $awarded,
                'correct' => $correct,
                'given' => $given,
                'expected' => $question->correct_answer,
            ];
        }

        $percentage = $total > 0 ? (int) round(($score / $total) * 100) : 0;
        $passed = $percentage >= $exam->pass_score;

        $attempt->update([
            'status' => ExamAttemptStatus::Graded,
            'submitted_at' => $attempt->submitted_at ?? now(),
            'score' => $score,
            'total_points' => $total,
            'percentage' => $percentage,
            'passed' => $passed,
            'grading' => $grading,
        ]);

        \App\Services\AuditLogger::examSubmitted($exam->id, $exam->title, $percentage, $passed);

        // إصدار شهادة تلقائية عند النجاح في الاختبار النهائي
        if ($passed && $exam->is_final) {
            $student = User::find($attempt->user_id);
            if ($student) {
                app(CertificateService::class)->issue($student, $exam->course, $attempt);
            }
        }

        return [
            'score' => $score,
            'total' => $total,
            'percentage' => $percentage,
            'passed' => $passed,
            'grading' => $grading,
        ];
    }
}
