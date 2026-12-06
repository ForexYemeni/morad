<?php

namespace App\Filament\Resources\HealthArticles\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HealthArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات المحتوى الصحي')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('العنوان')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('slug')
                            ->label('المعرف (slug)')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('يُترك فارغاً لتوليده تلقائياً'),

                        Textarea::make('excerpt')
                            ->label('المقتطف')
                            ->rows(2)
                            ->columnSpanFull(),

                        Textarea::make('body')
                            ->label('المحتوى')
                            ->rows(8)
                            ->columnSpanFull(),

                        TextInput::make('category')
                            ->label('التصنيف')
                            ->placeholder('مثال: صحة القلب')
                            ->maxLength(100),

                        Select::make('type')
                            ->label('النوع')
                            ->options([
                                'article' => 'مقال',
                                'video' => 'فيديو',
                            ])
                            ->default('article')
                            ->required()
                            ->native(false),

                        TextInput::make('read_minutes')
                            ->label('دقائق القراءة')
                            ->numeric()
                            ->default(5)
                            ->minValue(1)
                            ->maxValue(180),

                        FileUpload::make('cover')
                            ->label('صورة الغلاف')
                            ->image()
                            ->directory('health-articles')
                            ->maxSize(2048),

                        Select::make('status')
                            ->label('الحالة')
                            ->options([
                                'draft' => 'مسودة',
                                'published' => 'منشور',
                            ])
                            ->default('draft')
                            ->required()
                            ->native(false),
                    ]),
            ]);
    }
}
