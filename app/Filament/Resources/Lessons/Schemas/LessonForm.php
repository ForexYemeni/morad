<?php

namespace App\Filament\Resources\Lessons\Schemas;

use App\Models\CourseModule;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الدرس')
                    ->columns(2)
                    ->schema([
                        Select::make('module_id')
                            ->label('الوحدة')
                            ->options(
                                CourseModule::with('course')
                                    ->get()
                                    ->mapWithKeys(fn ($m) => [
                                        $m->id => ($m->course?->title ?? '—').' — '.$m->title,
                                    ])
                                    ->toArray()
                            )
                            ->required()
                            ->searchable()
                            ->preload(),

                        TextInput::make('title')
                            ->label('عنوان الدرس')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('position')
                            ->label('الترتيب')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->default(0),

                        TextInput::make('duration_minutes')
                            ->label('مدة الدرس (دقائق)')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->default(0),

                        TextInput::make('video_url')
                            ->label('رابط الفيديو التعليمي')
                            ->url()
                            ->maxLength(500)
                            ->columnSpanFull()
                            ->helperText('رابط YouTube أو رابط مباشر للفيديو'),

                        Textarea::make('content')
                            ->label('وصف محتوى الدرس')
                            ->rows(4)
                            ->columnSpanFull(),

                        Toggle::make('is_free')
                            ->label('درس مجاني (متاح دون تسجيل)')
                            ->default(false)
                            ->helperText('الدروس المجانية تُعرض كمعاينة للدورات المدفوعة'),
                    ]),
            ]);
    }
}
