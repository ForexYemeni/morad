<?php

namespace App\Filament\Actions;

use App\Enums\CourseStatus;
use App\Models\Course;
use Filament\Actions\Action;

class ArchiveCourseAction
{
    public static function make(): Action
    {
        return Action::make('archive')
            ->label('أرشفة')
            ->icon('heroicon-o-archive-box')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('أرشفة الدورة')
            ->modalDescription('ستتوقف الدورة عن قبول تسجيلات جديدة ولن تظهر للطلاب الجدد.')
            ->visible(fn (Course $record): bool => $record->status !== CourseStatus::Archived)
            ->authorize('update')
            ->action(function (Course $record): void {
                $record->update([
                    'status' => CourseStatus::Archived,
                    'enrollment_open' => false,
                ]);

                \Filament\Notifications\Notification::make()
                    ->title('تمت الأرشفة')
                    ->success()
                    ->send();
            });
    }
}
