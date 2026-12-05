<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('courses.view');
    }

    public function view(User $user, Course $course): bool
    {
        // المدرب يرى دوراته ودورات منشورة للجميع
        if ($this->ownsCourse($user, $course)) {
            return true;
        }

        return $user->hasPermission('courses.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('courses.create');
    }

    public function update(User $user, Course $course): bool
    {
        if ($user->hasPermission('courses.update')) {
            return true;
        }

        // المدرب يعدل دوراته فقط
        return $user->hasPermission('courses.manage_own') && $this->ownsCourse($user, $course);
    }

    public function delete(User $user, Course $course): bool
    {
        if ($user->hasPermission('courses.delete')) {
            return true;
        }

        return $user->hasPermission('courses.manage_own')
            && $this->ownsCourse($user, $course)
            && $course->enrollments()->count() === 0;
    }

    public function publish(User $user, Course $course): bool
    {
        if ($user->hasPermission('courses.publish')) {
            return true;
        }

        return $user->hasPermission('courses.manage_own') && $this->ownsCourse($user, $course);
    }

    public function manageContent(User $user, Course $course): bool
    {
        if ($user->hasPermission('content.manage')) {
            return true;
        }

        return $user->hasPermission('content.manage_own') && $this->ownsCourse($user, $course);
    }

    private function ownsCourse(User $user, Course $course): bool
    {
        return $course->instructor_id === $user->id
            || $course->additionalInstructors->contains('id', $user->id);
    }
}
