<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// ===== Telegram Bot API =====
Route::post('/telegram/webhook', [\App\Http\Controllers\Api\TelegramWebhookController::class, '__invoke'])
    ->name('api.telegram.webhook');

// ربط بالكود (يستدعى من البوت — بدون مصادقة، الكود himself هو المصادقة)
Route::post('/telegram/link', function (\Illuminate\Http\Request $request) {
    $data = $request->validate([
        'code' => ['required', 'string', 'size:6'],
        'chat_id' => ['required', 'string', 'max:64'],
        'username' => ['nullable', 'string', 'max:64'],
    ]);

    $result = app(\App\Services\TelegramService::class)->linkByCode(
        $data['code'],
        $data['chat_id'],
        $data['username'] ?? null
    );

    return response()->json([
        'success' => $result['success'],
        'message' => $result['message'],
        'user' => $result['user'] ?? null,
    ], $result['success'] ? 200 : 422);
})->name('api.telegram.link');

// حالة الربط لمستخدم مصادَق
Route::get('/telegram/status', function (\Illuminate\Http\Request $request) {
    $user = $request->user('sanctum');
    abort_unless($user, 401);

    $linked = \App\Models\TelegramLink::where('user_id', $user->id)->first();

    return response()->json([
        'linked' => (bool) $linked,
        'username' => $linked?->telegram_username,
        'linked_at' => $linked?->linked_at,
    ]);
})->middleware('auth:sanctum')->name('api.telegram.status');
