<?php

namespace App\Filament\Actions;

use App\Enums\CourseStatus;
use App\Models\Course;
use Filament\Actions\Action;

class PublishCourseAction
{
    public static function make(): Action
    {
        return Action::make('publish')
            ->label('نشر الدورة')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('نشر الدورة')
            ->modalDescription('هل تريد نشر هذه الدورة وجعلها متاحة للالتحاق؟')
            ->visible(fn (Course $record): bool => $record->status !== CourseStatus::Published)
            ->authorize('publish')
            ->action(function (Course $record): void {
                if (! $record->isReadyToPublish()) {
                    \Filament\Notifications\Notification::make()
                        ->title('تعذّر النشر')
                        ->body('الدورة ناقصة: العنوان، الوصفان، التخصص، المستوى، المدرب، والساعات (>0) مطلوبة جميعاً.')
                        ->danger()
                        ->send();

                    return;
                }

                $record->update([
                    'status' => CourseStatus::Published,
                    'published_at' => $record->published_at ?? now(),
                ]);

                \Filament\Notifications\Notification::make()
                    ->title('تم النشر')
                    ->body('أصبحت الدورة متاحة للالتحاق.')
                    ->success()
                    ->send();
            });
    }
}
