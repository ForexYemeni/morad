<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::get('/dashboard', [\App\Http\Controllers\HomeController::class, 'dashboard'])
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


require __DIR__.'/auth.php';

// تقديم ملفات الدروس التعليمية بشكل محمي
Route::get('/attachments/{attachment}', [\App\Http\Controllers\LessonAttachmentController::class, 'show'])
    ->middleware(['auth', 'active'])
    ->name('attachments.show');

// رفع وحذف مرفقات الدروس (لمن يملك صلاحية إدارة المحتوى)
Route::post('/lessons/{lesson}/attachments', [\App\Http\Controllers\LessonAttachmentUploadController::class, 'store'])
    ->middleware(['auth', 'active'])
    ->name('lessons.attachments.store');

Route::delete('/lessons/{lesson}/attachments/{attachment}', [\App\Http\Controllers\LessonAttachmentUploadController::class, 'destroy'])
    ->middleware(['auth', 'active'])
    ->name('lessons.attachments.destroy');

// تتبع إنجاز الدروس (الطالب — الحساب تلقائي)
Route::post('/lessons/{lesson}/view', [\App\Http\Controllers\LessonProgressController::class, 'view'])
    ->middleware(['auth', 'active'])->name('lessons.view');

Route::post('/lessons/{lesson}/complete', [\App\Http\Controllers\LessonProgressController::class, 'complete'])
    ->middleware(['auth', 'active'])->name('lessons.complete');

Route::post('/lessons/{lesson}/incomplete', [\App\Http\Controllers\LessonProgressController::class, 'incomplete'])
    ->middleware(['auth', 'active'])->name('lessons.incomplete');

Route::post('/lessons/{lesson}/watch-time', [\App\Http\Controllers\LessonProgressController::class, 'watchTime'])
    ->middleware(['auth', 'active'])->name('lessons.watch-time');

// ===== مسار أخذ الاختبار (يوجّه إلى مشغّل Filament) — /student/my-exams يُسجَّل تلقائياً من Filament =====
Route::middleware(['auth', 'active'])->prefix('student')->group(function () {
    Route::get('/exams/{exam}', [\App\Http\Controllers\ExamPageController::class, 'take'])->name('student.exams.take');
});

// ===== التحقق العام من الشهادات =====
// إيصالات الدفع (محمية بالصلاحيات)
Route::middleware('auth')->get('/admin/payments/{payment}/receipt', [\App\Http\Controllers\PaymentReceiptController::class, 'show'])
    ->name('payments.receipt');

Route::get('/verify/{serial}', [\App\Http\Controllers\CertificateVerifyController::class, 'show'])->name('certificates.verify');
Route::get('/verify/{serial}/download', [\App\Http\Controllers\CertificateVerifyController::class, 'download'])->name('certificates.download');

// ===== تصدير السجلات الرسمية =====
Route::middleware(['auth', 'active'])->prefix('exports')->group(function () {
    Route::get('/student/{student}/pdf', [\App\Http\Controllers\RecordExportController::class, 'studentPdf'])->name('exports.student.pdf');
    Route::get('/student/{student}/csv', [\App\Http\Controllers\RecordExportController::class, 'studentCsv'])->name('exports.student.csv');
    Route::get('/course/{course}/grades', [\App\Http\Controllers\RecordExportController::class, 'courseGrades'])->name('exports.course.grades');
});

// ===== بث الفيديو المحمي (رابط موقّع مؤقت) =====
Route::get('/lessons/{lesson}/video', [\App\Http\Controllers\VideoStreamController::class, 'stream'])
    ->middleware('signed')
    ->name('lessons.video');

// ===== الصفحات العامة =====
Route::get('/courses', [\App\Http\Controllers\PublicPageController::class, 'courses'])->name('public.courses');
Route::get('/courses/{slug}', [\App\Http\Controllers\PublicPageController::class, 'course'])->name('public.course');
Route::get('/tracks', [\App\Http\Controllers\PublicPageController::class, 'tracks'])->name('public.tracks');
Route::get('/instructors', [\App\Http\Controllers\PublicPageController::class, 'instructors'])->name('public.instructors');
Route::get('/health', [\App\Http\Controllers\PublicPageController::class, 'health'])->name('public.health');
Route::get('/about', [\App\Http\Controllers\PublicPageController::class, 'about'])->name('public.about');
Route::get('/terms', [\App\Http\Controllers\PublicPageController::class, 'terms'])->name('public.terms');
Route::get('/privacy', [\App\Http\Controllers\PublicPageController::class, 'privacy'])->name('public.privacy');

// ===== تقرير جاهزية الاعتماد (للإدارة فقط) =====
Route::middleware(['auth', 'active'])->get('/admin/accreditation-report', function () {
    abort_unless(auth()->user()?->isAdmin(), 403);
    $path = app(\App\Services\AccreditationReportService::class)->generatePdf();
    return response()->download($path, 'morad-accreditation-report.pdf', ['Content-Type' => 'application/pdf']);
})->name('admin.accreditation.report');
