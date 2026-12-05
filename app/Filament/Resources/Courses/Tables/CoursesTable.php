<?php

namespace App\Filament\Resources\Courses\Tables;

use App\Enums\CourseStatus;
use App\Models\Course;
use Filament\Actions;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('عنوان الدورة')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->limit(35),

                TextColumn::make('specialty.name')
                    ->label('التخصص')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('level.name')
                    ->label('المستوى')
                    ->badge()
                    ->color('info'),

                TextColumn::make('instructor.name')
                    ->label('المدرب')
                    ->placeholder('—')
                    ->limit(20),

                TextColumn::make('hours')
                    ->label('الساعات')
                    ->badge()
                    ->color('gray')
                    ->suffix(' س'),

                TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->value === 'free' ? 'success' : 'warning'),

                TextColumn::make('enrollments_count')
                    ->label('الملتحقون')
                    ->counts('enrollments')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),

                IconColumn::make('enrollment_open')
                    ->label('التسجيل')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('أُنشئت')
                    ->dateTime('Y/m/d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(
                        collect(CourseStatus::cases())
                            ->mapWithKeys(fn (CourseStatus $s) => [$s->value => $s->label()])
                            ->toArray()
                    ),

                SelectFilter::make('specialty_id')
                    ->label('التخصص')
                    ->relationship('specialty', 'name')
                    ->preload(),

                SelectFilter::make('level_id')
                    ->label('المستوى')
                    ->relationship('level', 'name')
                    ->preload(),

                SelectFilter::make('instructor_id')
                    ->label('المدرب')
                    ->relationship('instructor', 'name')
                    ->preload(),

                SelectFilter::make('type')
                    ->label('النوع')
                    ->options([
                        'free' => 'مجانية',
                        'paid' => 'مدفوعة',
                    ]),
            ])
            ->actions([
                \Filament\Actions\ViewAction::make()->label('معاينة'),
                EditAction::make()->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchOnBlur();
    }
}
