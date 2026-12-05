<?php

namespace App\Filament\Resources\CourseModules\Tables;

use Filament\Actions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CourseModulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('course.title')
                    ->label('الدورة')
                    ->searchable()
                    ->limit(25)
                    ->badge()
                    ->color('gray'),

                TextColumn::make('position')
                    ->label('الترتيب')
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('title')
                    ->label('عنوان الوحدة')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('lessons_count')
                    ->label('الدروس')
                    ->counts('lessons')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('description')
                    ->label('الوصف')
                    ->placeholder('—')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('course_id')
                    ->label('الدورة')
                    ->relationship('course', 'title')
                    ->searchable()
                    ->preload(),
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
