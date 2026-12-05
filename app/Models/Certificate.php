<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'serial',
        'user_id',
        'course_id',
        'exam_id',
        'student_name',
        'course_title',
        'final_score',
        'issued_at',
        'revoked_at',
        'revocation_reason',
    ];

    protected function casts(): array
    {
        return [
            'final_score' => 'decimal:2',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * هل الشهادة سارية (غير ملغاة)؟
     */
    public function isValid(): bool
    {
        return $this->revoked_at === null;
    }

    /**
     * توليد رقم مرجعي فريد: MORAD-XXXXX-XXXXX
     */
    public static function generateSerial(): string
    {
        do {
            $serial = 'MORAD-' . strtoupper(bin2hex(random_bytes(3))) . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while (static::where('serial', $serial)->exists());

        return $serial;
    }
}
