<?php

namespace App\Filament\Resources\CourseLevels\Pages;

use App\Filament\Resources\CourseLevels\CourseLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCourseLevels extends ListRecords
{
    protected static string $resource = CourseLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
