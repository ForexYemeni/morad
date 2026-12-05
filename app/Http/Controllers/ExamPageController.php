<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * إجراءات توجيه صفحات الاختبارات إلى صفحات Filament.
 */
class ExamPageController extends Controller
{
    public function take(Exam $exam): RedirectResponse
    {
        abort_unless(Auth::user()?->isStudent(), 403);

        return redirect('/student/exam-player?exam=' . $exam->id);
    }
}
