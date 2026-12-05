<?php

namespace App\Filament\Widgets;

use App\Models\Course;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestCourses extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Course::latest()->limit(8))
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('عنوان الدورة')->searchable()->limit(30),
                Tables\Columns\TextColumn::make('specialty.name')->label('التخصص'),
                Tables\Columns\TextColumn::make('level.name')->label('المستوى'),
                Tables\Columns\TextColumn::make('instructor.name')->label('المدرب')->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('أُضيفت')
                    ->dateTime('Y/m/d')
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
