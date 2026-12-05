<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramLinkCode extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'expires_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * توليد كود ربط صالح (6 أرقام) صالح 15 دقيقة.
     */
    public static function generateFor(User $user): self
    {
        // إلغاء الأكواد غير المستخدمة السابقة
        static::where('user_id', $user->id)
            ->whereNull('used_at')
            ->delete();

        do {
            $code = (string) random_int(100000, 999999);
        } while (static::where('code', $code)->exists());

        return static::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => now()->addMinutes(15),
        ]);
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
