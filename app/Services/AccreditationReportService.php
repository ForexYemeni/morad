<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * تقرير جاهزية الاعتماد — ملخص المنصة للجهة الرسمية.
 */
class AccreditationReportService
{
    public function stats(): array
    {
        return [
            'students' => User::whereHas('role', fn ($q) => $q->where('slug', 'student'))->count(),
            'instructors' => User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->count(),
            'courses_published' => Course::where('status', 'published')->count(),
            'enrollments' => Enrollment::whereIn('status', ['approved', 'completed'])->count(),
            'exams' => Exam::where('is_published', true)->count(),
            'exam_attempts' => ExamAttempt::where('status', 'graded')->count(),
            'certificates_valid' => Certificate::whereNull('revoked_at')->count(),
            'certificates_revoked' => Certificate::whereNotNull('revoked_at')->count(),
            'generated_at' => now(),
        ];
    }

    /**
     * توليد PDF تقرير الاعتماد — يعيد المسار المطلق.
     */
    public function generatePdf(): string
    {
        $stats = $this->stats();

        $features = [
            ['سجل المتدربين', 'حسابات موثقة بأرقام هوية رسمية وسجل التحاق كامل', true],
            ['الاختبارات الإلكترونية', 'بنك أسئلة، توقيت، تصحيح تلقائي، سجل درجات قابل للتدقيق', true],
            ['الشهادات الرقمية', 'رقم مرجعي فريد + رمز QR تحقق علني عبر الموقع', true],
            ['حماية المحتوى', 'تخزين خاص، روابط موقّعة مؤقتة، فحص صلاحيات على كل ملف', true],
            ['سجل التدقيق', 'تسجيل كل فعل حساس (دخول، إصدار شهادة، إلغاء، تصدير)', true],
            ['التقارير الرسمية', 'تصدير PDF و Excel للسجلات والدرجات للتدقيق', true],
            ['الربط بالبوت', 'إشعارات تيليجرام مربوطة بهوية الحساب', true],
            ['الاختبارات الآلية', 'مجموعة اختبارات برمجية شاملة تغطي كل وظيفة', true],
        ];

        $pdf = Pdf::loadView('exports.accreditation-report', [
            'stats' => $stats,
            'features' => $features,
        ]);

        $path = 'exports/accreditation-report-' . now()->format('Ymd-His') . '.pdf';
        Storage::disk('local')->put($path, $pdf->output());

        AuditLogger::recordExported('تقرير الاعتماد', 'المنصة');

        return Storage::disk('local')->path($path);
    }
}
