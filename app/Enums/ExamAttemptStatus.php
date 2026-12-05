<?php

namespace App\Enums;

enum ExamAttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'قيد المحاولة',
            self::Submitted => 'مُسلّم',
            self::Graded => 'مُصحَّح',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::InProgress => 'warning',
            self::Submitted => 'info',
            self::Graded => 'success',
        };
    }
}
