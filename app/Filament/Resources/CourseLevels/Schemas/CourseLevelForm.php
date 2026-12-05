<?php

namespace App\Filament\Resources\CourseLevels\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourseLevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات المستوى')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('اسم المستوى')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('slug')
                            ->label('المعرف (slug)')
                            ->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->helperText('يُترك فارغاً لتوليده تلقائياً'),

                        TextInput::make('position')
                            ->label('الترتيب')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->default(0)
                            ->helperText('الأصغر يظهر أولاً'),

                        TextInput::make('description')
                            ->label('الوصف')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
