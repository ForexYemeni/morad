<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Instructor = 'instructor';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'مدير النظام',
            self::Instructor => 'المدرب',
            self::Student => 'المتدرب',
        };
    }

    public function panelPath(): string
    {
        return match ($this) {
            self::Admin => 'admin',
            self::Instructor => 'instructor',
            self::Student => 'student',
        };
    }
}
