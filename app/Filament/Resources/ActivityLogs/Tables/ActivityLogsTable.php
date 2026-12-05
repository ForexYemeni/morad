<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('الوقت')
                    ->dateTime('Y/m/d H:i:s')
                    ->sortable()
                    ->weight('semibold'),

                TextColumn::make('user.name')
                    ->label('المستخدم')
                    ->placeholder('نظام')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('action')
                    ->label('الإجراء')
                    ->badge()
                    ->color('info')
                    ->searchable(),

                TextColumn::make('description')
                    ->label('الوصف')
                    ->limit(50)
                    ->placeholder('—'),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('المستخدم')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('action')
                    ->label('الإجراء')
                    ->options([
                        'login' => 'تسجيل دخول',
                        'logout' => 'تسجيل خروج',
                        'user.created' => 'إنشاء مستخدم',
                        'user.updated' => 'تعديل مستخدم',
                        'course.created' => 'إنشاء دورة',
                        'course.updated' => 'تعديل دورة',
                        'course.published' => 'نشر دورة',
                        'enrollment.created' => 'تسجيل طالب',
                        'enrollment.updated' => 'تعديل تسجيل',
                    ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
