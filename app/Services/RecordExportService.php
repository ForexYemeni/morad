<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * تصدير السجلات الرسمية (PDF + CSV) للتدقيق.
 */
class RecordExportService
{
    /**
     * السجل الكامل لطالب: الدورات، الدرجات، الشهادات.
     */
    public function studentRecord(User $student): array
    {
        $enrollments = Enrollment::with(['course.specialty', 'course.instructor'])
            ->where('user_id', $student->id)
            ->get();

        $attempts = ExamAttempt::with(['exam.course'])
            ->where('user_id', $student->id)
            ->where('status', 'graded')
            ->orderByDesc('submitted_at')
            ->get();

        $certificates = Certificate::where('user_id', $student->id)->get();

        return [
            'student' => $student,
            'enrollments' => $enrollments,
            'attempts' => $attempts,
            'certificates' => $certificates,
            'exported_at' => now(),
        ];
    }

    /**
     * توليد PDF للسجل الكامل لطالب.
     * يعيد المسار المطلق للملف.
     */
    public function studentRecordPdf(User $student): string
    {
        $data = $this->studentRecord($student);

        $pdf = Pdf::loadView('exports.student-record', $data);
        $path = "exports/student-{$student->id}-" . now()->format('Ymd-His') . '.pdf';
        Storage::disk('local')->put($path, $pdf->output());

        AuditLogger::recordExported('سجل الطالب PDF', $student->name);

        return Storage::disk('local')->path($path);
    }

    /**
     * تصدير CSV لسجل الطالب (للتفريغ الأدبي/الأكاديمي).
     */
    public function studentRecordCsv(User $student): string
    {
        $data = $this->studentRecord($student);

        $rows = [
            ['النوع', 'العنوان', 'الحالة/الدرجة', 'التاريخ'],
        ];

        foreach ($data['enrollments'] as $e) {
            $rows[] = [
                'التحاق',
                $e->course?->title ?? '—',
                $e->status->label(),
                $e->created_at->format('Y-m-d'),
            ];
        }

        foreach ($data['attempts'] as $a) {
            $rows[] = [
                'اختبار',
                $a->exam?->title ?? '—',
                $a->percentage . '% (' . ($a->passed ? 'ناجح' : 'راسب') . ')',
                $a->submitted_at?->format('Y-m-d') ?? '—',
            ];
        }

        foreach ($data['certificates'] as $c) {
            $rows[] = [
                'شهادة',
                $c->course_title,
                $c->serial . ' — ' . $c->final_score . '%' . ($c->isValid() ? '' : ' (ملغاة)'),
                $c->issued_at->format('Y-m-d'),
            ];
        }

        // BOM للفتح الصحيح في Excel العربي + رأس يحدد الطالب
        $csv = "\xEF\xBB\xBF";
        $csv .= '"السجل الأكاديمي — ' . str_replace('"', '""', $student->name) . ' (' . str_replace('"', '""', $student->email) . ')' . "\r\n\r\n";
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', $row)) . "\r\n";
        }

        $path = "exports/student-{$student->id}-" . now()->format('Ymd-His') . '.csv';
        Storage::disk('local')->put($path, $csv);

        AuditLogger::recordExported('سجل الطالب CSV', $student->name);

        return Storage::disk('local')->path($path);
    }

    /**
     * تصدير درجات دورة كاملة (للمدرب/الإدارة) — CSV.
     */
    public function courseGradesCsv(Course $course): string
    {
        $enrollments = Enrollment::with(['user', 'course'])
            ->where('course_id', $course->id)
            ->where('status', '!=', 'cancelled')
            ->get();

        $rows = [
            ['اسم الطالب', 'البريد', 'حالة الالتحاق', 'أفضل درجة اختبار (%)', 'الشهادة'],
        ];

        foreach ($enrollments as $enrollment) {
            $user = $enrollment->user;
            $best = ExamAttempt::where('user_id', $user->id)
                ->whereHas('exam', fn ($q) => $q->where('course_id', $course->id))
                ->where('status', 'graded')
                ->max('percentage');

            $cert = Certificate::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->first();

            $rows[] = [
                $user->name,
                $user->email,
                $enrollment->status->label(),
                $best !== null ? $best . '%' : '—',
                $cert ? $cert->serial : '—',
            ];
        }

        $csv = "\xEF\xBB\xBF";
        $csv .= '"درجات دورة — ' . str_replace('"', '""', $course->title) . '"' . "\r\n\r\n";
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', $row)) . "\r\n";
        }

        $path = "exports/course-{$course->id}-grades-" . now()->format('Ymd-His') . '.csv';
        Storage::disk('local')->put($path, $csv);

        AuditLogger::recordExported('درجات الدورة CSV', $course->title);

        return Storage::disk('local')->path($path);
    }
}
