<?php

namespace App\Filament\Resources\Enrollments\Schemas;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EnrollmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات التسجيل')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('الطالب')
                            ->options(
                                User::whereHas('role', fn ($q) => $q->where('slug', 'student'))
                                    ->where('is_active', true)
                                    ->pluck('name', 'id')
                            )
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('course_id')
                            ->label('الدورة')
                            ->options(Course::pluck('title', 'id'))
                            ->required()
                            ->searchable()
                            ->preload(),

                        Select::make('status')
                            ->label('حالة التسجيل')
                            ->options(
                                collect(EnrollmentStatus::cases())
                                    ->mapWithKeys(fn (EnrollmentStatus $s) => [$s->value => $s->label()])
                                    ->toArray()
                            )
                            ->default(EnrollmentStatus::Pending->value)
                            ->required()
                            ->native(false)
                            ->helperText('القبول والرفض من الإدارة أو المدرب المختص'),
                    ]),
            ]);
    }
}
