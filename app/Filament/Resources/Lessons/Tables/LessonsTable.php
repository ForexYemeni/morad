<?php

namespace App\Filament\Resources\Lessons\Tables;

use Filament\Actions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LessonsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('module.course.title')
                    ->label('الدورة')
                    ->searchable()
                    ->limit(20)
                    ->badge()
                    ->color('gray'),

                TextColumn::make('module.title')
                    ->label('الوحدة')
                    ->limit(20)
                    ->placeholder('—'),

                TextColumn::make('position')
                    ->label('الترتيب')
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('title')
                    ->label('عنوان الدرس')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('duration_minutes')
                    ->label('المدة')
                    ->badge()
                    ->color('gray')
                    ->suffix(' د'),

                IconColumn::make('is_free')
                    ->label('مجاني')
                    ->boolean(),

                TextColumn::make('attachments_count')
                    ->label('المرفقات')
                    ->counts('attachments')
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                SelectFilter::make('module_id')
                    ->label('الوحدة')
                    ->relationship('module', 'title')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('is_free')
                    ->label('النوع')
                    ->options([
                        '1' => 'مجاني',
                        '0' => 'مقيد',
                    ]),
            ])
            ->actions([
                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ])
            ->reorderable('position')
            ->defaultSort('position')
            ->searchOnBlur();
    }
}
