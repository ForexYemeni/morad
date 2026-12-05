<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * مسجّل النشاط المركزي — يُستخدم لتدقيق الأفعال الحساسة.
 */
class AuditLogger
{
    public static function log(
        string $action,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
    ): ActivityLog {
        return ActivityLog::record(
            action: $action,
            user: $user ?? Auth::user(),
            description: $description,
            subject: $subject,
            properties: $properties,
        );
    }

    // ===== أفعال مختصرة =====

    public static function login(?User $user = null): void
    {
        self::log('login', 'تسجيل دخول ناجح', $user, [], $user);
    }

    public static function logout(?User $user = null): void
    {
        self::log('logout', 'تسجيل خروج', $user, [], $user);
    }

    public static function enrollmentRequested(int $courseId, string $courseTitle): void
    {
        self::log('enrollment.requested', "طلب الالتحاق بـ {$courseTitle}", null, ['course_id' => $courseId]);
    }

    public static function enrollmentDecided(int $enrollmentId, string $decision, string $courseTitle): void
    {
        self::log("enrollment.{$decision}", "{$decision} — {$courseTitle}", null, ['enrollment_id' => $enrollmentId]);
    }

    public static function examSubmitted(int $examId, string $examTitle, int $percentage, bool $passed): void
    {
        self::log('exam.submitted', "تسليم: {$examTitle} — {$percentage}% " . ($passed ? 'ناجح' : 'راسب'), null, [
            'exam_id' => $examId,
            'percentage' => $percentage,
            'passed' => $passed,
        ]);
    }

    public static function certificateIssued(string $serial, string $courseTitle): void
    {
        self::log('certificate.issued', "إصدار شهادة {$serial} لـ {$courseTitle}", null, [
            'serial' => $serial,
        ]);
    }

    public static function certificateRevoked(string $serial, string $reason): void
    {
        self::log('certificate.revoked', "إلغاء شهادة {$serial}: {$reason}", null, [
            'serial' => $serial,
            'reason' => $reason,
        ]);
    }

    public static function recordExported(string $type, string $subjectName): void
    {
        self::log('export.record', "تصدير {$type} — {$subjectName}");
    }
}
