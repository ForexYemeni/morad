<?php

namespace App\Policies;

use App\Models\LessonProgress;
use App\Models\User;

class LessonProgressPolicy
{
    /**
     * الطالب يرى تقدمه فقط — ولا يعدله يدوياً أبداً.
     */
    public function view(User $user, LessonProgress $progress): bool
    {
        if ($user->hasPermission('progress.view_all')) {
            return true;
        }

        return $user->hasPermission('progress.view_own') && $progress->user_id === $user->id;
    }

    /**
     * لا أحد يعدل نسبة الإنجاز يدوياً — تُحسب تلقائياً فقط.
     */
    public function update(User $user, LessonProgress $progress): bool
    {
        return false;
    }

    public function delete(User $user, LessonProgress $progress): bool
    {
        return false;
    }
}
