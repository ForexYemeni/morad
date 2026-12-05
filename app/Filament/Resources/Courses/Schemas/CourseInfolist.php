<?php

namespace App\Filament\Resources\Courses\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الدورة')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title')
                            ->label('العنوان')
                            ->weight('bold')
                            ->columnSpan(2),

                        TextEntry::make('specialty.name')
                            ->label('التخصص')
                            ->badge()
                            ->color('gray'),

                        TextEntry::make('level.name')
                            ->label('المستوى')
                            ->badge()
                            ->color('info'),

                        TextEntry::make('instructor.name')
                            ->label('المدرب')
                            ->placeholder('—'),

                        TextEntry::make('hours')
                            ->label('الساعات')
                            ->suffix(' ساعة'),

                        TextEntry::make('type')
                            ->label('النوع')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state->label())
                            ->color(fn ($state) => $state->value === 'free' ? 'success' : 'warning'),

                        TextEntry::make('price')
                            ->label('الرسوم')
                            ->formatStateUsing(fn ($state) => number_format((float) $state, 2).' ر.س')
                            ->visible(fn ($record) => $record->type->value === 'paid'),

                        TextEntry::make('status')
                            ->label('الحالة')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state->label())
                            ->color(fn ($state) => $state->color()),

                        IconEntry::make('enrollment_open')
                            ->label('التسجيل مفتوح')
                            ->boolean(),
                    ]),

                Section::make('الأوصاف')
                    ->schema([
                        TextEntry::make('short_description')
                            ->label('وصف مختصر')
                            ->columnSpan(2),

                        TextEntry::make('detailed_description')
                            ->label('وصف تفصيلي')
                            ->markdown()
                            ->columnSpan(2),
                    ]),

                Section::make('المتطلبات والأهداف')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('requirements')
                            ->label('متطلبات الالتحاق')
                            ->listWithLineBreaks()
                            ->placeholder('—'),

                        TextEntry::make('objectives')
                            ->label('الأهداف')
                            ->listWithLineBreaks()
                            ->placeholder('—'),

                        TextEntry::make('outcomes')
                            ->label('المخرجات')
                            ->listWithLineBreaks()
                            ->placeholder('—'),
                    ]),

                Section::make('الحالة والنشر')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('published_at')
                            ->label('تاريخ النشر')
                            ->dateTime('Y/m/d H:i')
                            ->placeholder('غير منشورة'),

                        TextEntry::make('enrollments_count')
                            ->label('عدد المسجلين')
                            ->state(fn ($record) => $record->enrollments()->count()),

                        TextEntry::make('modules_count')
                            ->label('عدد الوحدات')
                            ->state(fn ($record) => $record->modules()->count()),

                        TextEntry::make('created_at')
                            ->label('أُنشئت')
                            ->dateTime('Y/m/d H:i'),
                    ]),
            ]);
    }
}
