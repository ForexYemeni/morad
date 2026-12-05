<?php

namespace App\Filament\Actions;

use App\Models\Course;
use Filament\Actions\Action;

class ToggleEnrollmentAction
{
    public static function make(): Action
    {
        return Action::make('toggleEnrollment')
            ->label(fn (Course $record): string => $record->enrollment_open ? 'إيقاف التسجيل' : 'فتح التسجيل')
            ->icon(fn (Course $record): string => $record->enrollment_open ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
            ->color(fn (Course $record): string => $record->enrollment_open ? 'danger' : 'success')
            ->requiresConfirmation()
            ->modalHeading(fn (Course $record): string => $record->enrollment_open ? 'إيقاف التسجيل' : 'فتح التسجيل')
            ->authorize('update')
            ->action(function (Course $record): void {
                $record->update(['enrollment_open' => ! $record->enrollment_open]);

                \Filament\Notifications\Notification::make()
                    ->title($record->enrollment_open ? 'فُتح التسجيل' : 'أُوقف التسجيل')
                    ->success()
                    ->send();
            });
    }
}
