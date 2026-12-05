<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Actions\ArchiveCourseAction;
use App\Filament\Actions\PublishCourseAction;
use App\Filament\Actions\ToggleEnrollmentAction;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCourse extends EditRecord
{
    protected static string $resource = CourseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('معاينة'),
            PublishCourseAction::make(),
            ToggleEnrollmentAction::make(),
            ArchiveCourseAction::make(),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
