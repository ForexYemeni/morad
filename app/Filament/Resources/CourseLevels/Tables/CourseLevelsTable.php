<?php

namespace App\Filament\Resources\CourseLevels\Tables;

use Filament\Actions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CourseLevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position')
                    ->label('الترتيب')
                    ->sortable()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('name')
                    ->label('اسم المستوى')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('slug')
                    ->label('المعرف')
                    ->badge()
                    ->color('info'),

                TextColumn::make('description')
                    ->label('الوصف')
                    ->placeholder('—')
                    ->limit(40),

                TextColumn::make('courses_count')
                    ->label('الدورات')
                    ->counts('courses')
                    ->badge()
                    ->color('primary'),
            ])
            ->actions([
                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ])
            ->defaultSort('position');
    }
}
