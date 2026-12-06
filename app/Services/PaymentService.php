<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentWallet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * إرسال دفعة بإيصال — ينشئ دفعة معلّقة + تسجيل التحاق معلّق.
     *
     * @throws ValidationException
     */
    public function submit(User $student, Course $course, PaymentWallet $wallet, UploadedFile $receipt, ?string $notes = null): Payment
    {
        if (! $student->isStudent()) {
            throw ValidationException::withMessages(['payment' => 'هذا الحساب ليس حساب طالب.']);
        }

        if (! $course->isPublished()) {
            throw ValidationException::withMessages(['payment' => 'هذه الدورة غير منشورة.']);
        }

        if (! $course->requiresPayment()) {
            throw ValidationException::withMessages(['payment' => 'هذه الدورة مجانية — لا تحتاج دفعاً.']);
        }

        if (! $course->enrollment_open) {
            throw ValidationException::withMessages(['payment' => 'التسجيل مغلق حالياً في هذه الدورة.']);
        }

        if (! $wallet->is_active) {
            throw ValidationException::withMessages(['payment' => 'محفظة الدفع غير متاحة.']);
        }

        $existingPayment = Payment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existingPayment && $existingPayment->status !== PaymentStatus::Rejected) {
            $message = $existingPayment->status === PaymentStatus::Pending
                ? 'لديك دفعة قيد المراجعة لهذه الدورة.'
                : 'تم اعتماد دفعتك لهذه الدورة مسبقاً.';

            throw ValidationException::withMessages(['payment' => $message]);
        }

        // منع تسجيل مكرر (نفس منطق EnrollmentService)
        $existingEnrollment = Enrollment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existingEnrollment && in_array($existingEnrollment->status, [EnrollmentStatus::Pending, EnrollmentStatus::Approved, EnrollmentStatus::Completed], true)) {
            $message = match ($existingEnrollment->status) {
                EnrollmentStatus::Pending => 'لديك طلب التحاق معلق بهذه الدورة.',
                EnrollmentStatus::Approved => 'أنت مسجل مسبقاً في هذه الدورة.',
                EnrollmentStatus::Completed => 'أكملت هذه الدورة مسبقاً.',
            };

            throw ValidationException::withMessages(['payment' => $message]);
        }

        $path = $receipt->store('payments/receipts/'.$student->id, 'local');

        if (! $path) {
            throw ValidationException::withMessages(['payment' => 'تعذّر حفظ الإيصال — حاول مجدداً.']);
        }

        // حذف دفعة مرفوضة سابقة (سنسمح بإعادة الإرسال)
        if ($existingPayment) {
            Storage::disk('local')->delete($existingPayment->receipt_path);
            $existingPayment->delete();
        }

        if ($existingEnrollment) {
            $existingEnrollment->delete();
        }

        $payment = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'wallet_id' => $wallet->id,
            'amount' => $course->price,
            'receipt_path' => $path,
            'status' => PaymentStatus::Pending,
            'notes' => $notes,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Pending,
            'enrolled_at' => now(),
        ]);

        return $payment;
    }

    /**
     * اعتماد الدفعة → قبول التسجيل وفتح الدورة.
     *
     * @throws ValidationException
     */
    public function approve(Payment $payment, User $reviewer, ?string $note = null): Payment
    {
        $this->authorizeReviewer($payment, $reviewer);

        if ($payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages(['payment' => 'هذه الدفعة تمت مراجعتها مسبقاً.']);
        }

        $payment->update([
            'status' => PaymentStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $enrollment = Enrollment::where('user_id', $payment->user_id)
            ->where('course_id', $payment->course_id)
            ->first();

        if ($enrollment) {
            app(EnrollmentService::class)->approve($enrollment);
        } else {
            Enrollment::create([
                'user_id' => $payment->user_id,
                'course_id' => $payment->course_id,
                'status' => EnrollmentStatus::Approved,
                'enrolled_at' => now(),
                'started_at' => now(),
            ]);
        }

        return $payment->refresh();
    }

    /**
     * رفض الدفعة → رفض التسجيل.
     *
     * @throws ValidationException
     */
    public function reject(Payment $payment, User $reviewer, ?string $note = null): Payment
    {
        $this->authorizeReviewer($payment, $reviewer);

        if ($payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages(['payment' => 'هذه الدفعة تمت مراجعتها مسبقاً.']);
        }

        $payment->update([
            'status' => PaymentStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $enrollment = Enrollment::where('user_id', $payment->user_id)
            ->where('course_id', $payment->course_id)
            ->where('status', EnrollmentStatus::Pending)
            ->first();

        if ($enrollment) {
            app(EnrollmentService::class)->reject($enrollment);
        }

        return $payment->refresh();
    }

    private function authorizeReviewer(Payment $payment, User $reviewer): void
    {
        $isCourseOwner = $payment->course?->instructor_id === $reviewer->id;

        abort_unless($reviewer->isAdmin() || $isCourseOwner, 403);
    }
}
