<?php

namespace App\Filament\Resources\HealthArticles\Tables;

use Filament\Actions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class HealthArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('العنوان')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(40),

                TextColumn::make('category')
                    ->label('التصنيف')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'video' ? 'فيديو' : 'مقال')
                    ->color(fn (string $state): string => $state === 'video' ? 'warning' : 'primary'),

                TextColumn::make('read_minutes')
                    ->label('دقائق')
                    ->suffix(' د')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'published' ? 'منشور' : 'مسودة')
                    ->color(fn (string $state): string => $state === 'published' ? 'success' : 'gray'),

                TextColumn::make('published_at')
                    ->label('نُشر')
                    ->dateTime('Y/m/d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options([
                        'published' => 'منشور',
                        'draft' => 'مسودة',
                    ]),
                SelectFilter::make('type')
                    ->label('النوع')
                    ->options([
                        'article' => 'مقال',
                        'video' => 'فيديو',
                    ]),
                TrashedFilter::make(),
            ])
            ->actions([
                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make()->label('استعادة'),
                    ForceDeleteBulkAction::make()->label('حذف نهائي'),
                    DeleteBulkAction::make()->label('حذف'),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchOnBlur();
    }
}
