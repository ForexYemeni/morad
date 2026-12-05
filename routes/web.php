<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect('/'.auth()->user()->role?->panelPath());
    }

    // الزائر يذهب لصفحة الدخول الموحدة الفاخرة
    return redirect('/login');
})->name('home');

Route::get('/dashboard', function () {
    $user = auth()->user();

    // بدون دور → صفحة الدخول
    if (! $user || ! $user->role) {
        return redirect('/login');
    }

    // توجيه كل دور للوحته الخاصة
    return redirect('/'.$user->role->panelPath());
})->middleware(['auth', 'verified'])->name('dashboard');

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
