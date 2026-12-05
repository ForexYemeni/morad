<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * خدمة إصدار الشهادات الإلكترونية مع رمز تحقق QR.
 */
class CertificateService
{
    /**
     * إصدار شهادة لطالب نجح في الاختبار النهائي لدورة.
     * لا تُصدر شهادتين لنفس (طالب + دورة) — تُرجع الشهادة الموجودة.
     */
    public function issue(User $student, Course $course, ExamAttempt $attempt): Certificate
    {
        abort_unless($attempt->passed ?? false, 422, 'الطالب لم يجتز الاختبار.');
        abort_unless($attempt->exam?->is_final ?? false, 422, 'الاختبار ليس نهائياً.');

        // منع التكرار
        $existing = Certificate::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->whereNull('revoked_at')
            ->first();

        if ($existing) {
            return $existing;
        }

        $certificate = Certificate::create([
            'serial' => Certificate::generateSerial(),
            'user_id' => $student->id,
            'course_id' => $course->id,
            'exam_id' => $attempt->exam_id,
            'student_name' => $student->name,
            'course_title' => $course->title,
            'final_score' => $attempt->percentage,
            'issued_at' => now(),
        ]);

        \App\Services\AuditLogger::certificateIssued($certificate->serial, $course->title);

        return $certificate;
    }

    /**
     * توليد رابط التحقق العام للشهادة.
     */
    public function verificationUrl(Certificate $certificate): string
    {
        return url('/verify/' . $certificate->serial);
    }

    /**
     * توليد ملف PDF للشهادة وحفظه في التخزين الخاص.
     * يعيد المسار النسبي أو null عند الفشل.
     */
    public function generatePdf(Certificate $certificate): ?string
    {
        if (!$certificate->isValid()) {
            return null;
        }

        $verifyUrl = $this->verificationUrl($certificate);

        // رمز QR كصورة SVG مضمّنة
        $qrSvg = QrCode::format('svg')
            ->size(180)
            ->errorCorrection('M')
            ->generate($verifyUrl);

        $qrBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        $pdf = Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate,
            'verifyUrl' => $verifyUrl,
            'qrBase64' => $qrBase64,
            'issuedDate' => $certificate->issued_at->locale('ar')->isoFormat('D MMMM YYYY'),
        ]);

        $path = "certificates/{$certificate->serial}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        return Storage::disk('local')->path($path);
    }

    /**
     * إلغاء شهادة مع سبب.
     */
    public function revoke(Certificate $certificate, string $reason): void
    {
        $certificate->update([
            'revoked_at' => now(),
            'revocation_reason' => $reason,
        ]);

        \App\Services\AuditLogger::certificateRevoked($certificate->serial, $reason);
    }
}
