<?php

namespace App\Filament\Resources\CourseLevels\Pages;

use App\Filament\Resources\CourseLevels\CourseLevelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourseLevel extends EditRecord
{
    protected static string $resource = CourseLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
