<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * إعدادات النظام (key/value) — تُقرأ وتُكتب من لوحة الإدارة.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $row = static::where('key', $key)->first();

        return $row?->value ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function forget(string $key): void
    {
        static::where('key', $key)->delete();
    }
}
