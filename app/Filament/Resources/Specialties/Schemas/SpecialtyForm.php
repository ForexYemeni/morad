<?php

namespace App\Filament\Resources\Specialties\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SpecialtyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات التخصص')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('اسم التخصص')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('slug')
                            ->label('المعرف (slug)')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('يُترك فارغاً لتوليده تلقائياً'),

                        Textarea::make('description')
                            ->label('الوصف')
                            ->rows(3)
                            ->columnSpanFull(),

                        FileUpload::make('image')
                            ->label('صورة التخصص')
                            ->image()
                            ->directory('specialties')
                            ->maxSize(2048)
                            ->columnSpanFull(),

                        Select::make('status')
                            ->label('الحالة')
                            ->options([
                                'active' => 'نشطة',
                                'inactive' => 'معطلة',
                            ])
                            ->default('active')
                            ->required()
                            ->native(false),
                    ]),
            ]);
    }
}
