<?php

namespace App\Filament\Resources\CourseModules\Schemas;

use App\Models\Course;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourseModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الوحدة')
                    ->schema([
                        Select::make('course_id')
                            ->label('الدورة')
                            ->options(Course::pluck('title', 'id'))
                            ->required()
                            ->searchable()
                            ->preload(),

                        TextInput::make('title')
                            ->label('عنوان الوحدة')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('position')
                            ->label('الترتيب')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->default(0),

                        Textarea::make('description')
                            ->label('الوصف')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }
}
