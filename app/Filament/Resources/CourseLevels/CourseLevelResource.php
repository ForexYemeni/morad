<?php

namespace App\Filament\Resources\CourseLevels;

use App\Filament\Resources\CourseLevels\Pages\CreateCourseLevel;
use App\Filament\Resources\CourseLevels\Pages\EditCourseLevel;
use App\Filament\Resources\CourseLevels\Pages\ListCourseLevels;
use App\Filament\Resources\CourseLevels\Schemas\CourseLevelForm;
use App\Filament\Resources\CourseLevels\Tables\CourseLevelsTable;
use App\Models\CourseLevel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CourseLevelResource extends Resource
{
    protected static ?string $model = CourseLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3BottomLeft;

    protected static ?string $navigationLabel = 'المستويات';

    protected static ?string $modelLabel = 'مستوى';

    protected static ?string $pluralModelLabel = 'المستويات';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return CourseLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CourseLevelsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseLevels::route('/'),
            'create' => CreateCourseLevel::route('/create'),
            'edit' => EditCourseLevel::route('/{record}/edit'),
        ];
    }
}
