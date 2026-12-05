<?php

namespace App\Enums;

enum CourseType: string
{
    case Free = 'free';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'مجانية',
            self::Paid => 'مدفوعة',
        };
    }
}
