<?php

namespace App\Enums;

enum ExamQuestionType: string
{
    case MultipleChoice = 'mcq';
    case TrueFalse = 'true_false';
    case ShortText = 'short_text';

    public function label(): string
    {
        return match ($this) {
            self::MultipleChoice => 'اختيار من متعدد',
            self::TrueFalse => 'صح / خطأ',
            self::ShortText => 'إجابة قصيرة',
        };
    }
}
