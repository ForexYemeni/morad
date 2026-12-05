<?php

namespace App\Policies;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('enrollments.manage') || $user->hasPermission('enrollments.view_own');
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        if ($user->hasPermission('enrollments.manage')) {
            return true;
        }

        // الطالب يرى تسجيله فقط
        if ($user->hasPermission('enrollments.view_own')) {
            return $enrollment->user_id === $user->id;
        }

        // المدرب يرى تسجيلات دوراته
        return $enrollment->course?->instructor_id === $user->id;
    }

    public function create(User $user): bool
    {
        // الإدارة تنشئ التسجيلات، والطالب يطلب الالتحاق عبر مسار مخصص
        return $user->hasPermission('enrollments.manage');
    }

    /**
     * طلب الالتحاق: الطالب ينشئ تسجيلاً لنفسه فقط.
     */
    public function request(User $user, Enrollment $enrollment): bool
    {
        return $user->hasPermission('enrollments.request')
            && $enrollment->user_id === $user->id;
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        // إدارة حالات التسجيل (قبول/رفض/إكمال) لمن يملك صلاحية manage فقط
        return $user->hasPermission('enrollments.manage');
    }

    /**
     * الطالب يلغي تسجيله هو (pending/approved) — دون تغيير الحالة لقبول ذاتي.
     */
    public function cancel(User $user, Enrollment $enrollment): bool
    {
        return $user->hasPermission('enrollments.request')
            && $enrollment->user_id === $user->id
            && in_array($enrollment->status, [EnrollmentStatus::Pending, EnrollmentStatus::Approved], true);
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return $user->hasPermission('enrollments.manage');
    }
}
