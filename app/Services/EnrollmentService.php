<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    /**
     * طلب التالتحاق بدورة — يمنع التسجيل المكرر وفق سياسة التسجيل.
     *
     * @throws ValidationException
     */
    public function request(User $student, Course $course): Enrollment
    {
        if (! $student->isStudent()) {
            throw ValidationException::withMessages([
                'course' => 'هذا الحساب ليس حساب طالب.',
            ]);
        }

        if (! $course->isPublished()) {
            throw ValidationException::withMessages([
                'course' => 'هذه الدورة غير منشورة.',
            ]);
        }

        if (! $course->enrollment_open) {
            throw ValidationException::withMessages([
                'course' => 'التسجيل مغلق حالياً في هذه الدورة.',
            ]);
        }

        // الدورات المدفوعة — عبر الدفع بالإيصال فقط
        if ($course->requiresPayment()) {
            throw ValidationException::withMessages([
                'course' => 'هذه دورة مدفوعة — يرجى إتمام الدفع وإرفاق الإيصال أولاً.',
            ]);
        }

        // منع التسجيل المكرر — أي حالة سابقة تحجب طلباً جديداً
        $existing = Enrollment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing) {
            $message = match ($existing->status) {
                EnrollmentStatus::Pending => 'لديك طلب التحاق معلق بهذه الدورة.',
                EnrollmentStatus::Approved => 'أنت مسجل مسبقاً في هذه الدورة.',
                EnrollmentStatus::Completed => 'أكملت هذه الدورة مسبقاً.',
                EnrollmentStatus::Rejected => 'تم رفض طلبك السابق لهذه الدورة.',
                EnrollmentStatus::Cancelled => 'ألغيت تسجيلك سابقاً في هذه الدورة — تواصل مع الإدارة لإعادة التسجيل.',
            };

            throw ValidationException::withMessages(['course' => $message]);
        }

        return Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Pending,
            'enrolled_at' => now(),
        ]);
    }

    /**
     * قبول التسجيل (للإدارة أو المدرب المسؤول).
     */
    public function approve(Enrollment $enrollment): Enrollment
    {
        $course = $enrollment->course;

        // الدورات المدفوعة — لا قبول بدون دفعة معتمدة
        if ($course && $course->requiresPayment()) {
            $paid = \App\Models\Payment::where('user_id', $enrollment->user_id)
                ->where('course_id', $enrollment->course_id)
                ->where('status', \App\Enums\PaymentStatus::Approved)
                ->exists();

            if (! $paid) {
                throw ValidationException::withMessages([
                    'enrollment' => 'هذه الدورة مدفوعة — لا يمكن قبول التسجيل قبل اعتماد الدفعة.',
                ]);
            }
        }

        $enrollment->update([
            'status' => EnrollmentStatus::Approved,
            'started_at' => $enrollment->started_at ?? now(),
        ]);

        return $enrollment;
    }

    /**
     * رفض التسجيل.
     */
    public function reject(Enrollment $enrollment): Enrollment
    {
        $enrollment->update(['status' => EnrollmentStatus::Rejected]);

        return $enrollment;
    }

    /**
     * إكمال الدورة.
     */
    public function complete(Enrollment $enrollment): Enrollment
    {
        $enrollment->update([
            'status' => EnrollmentStatus::Completed,
            'completed_at' => now(),
        ]);

        return $enrollment;
    }

    /**
     * إلغاء من الطالب.
     */
    public function cancel(Enrollment $enrollment): Enrollment
    {
        $enrollment->update(['status' => EnrollmentStatus::Cancelled]);

        return $enrollment;
    }
}
