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
                            ->options(fn () => User::whereHas('role', fn ($q) => $q->where('slug', 'student'))
                                ->where('is_active', true)
                                ->pluck('name', 'id')
                                ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live(),

                        Select::make('course_id')
                            ->label('الدورة')
                            ->options(fn () => Course::pluck('title', 'id')
                                ->mapWithKeys(fn ($title, $id) => [(string) $id => $title])
                                ->all())
                            ->required()
                            ->native(true)
                            ->live(),

                        Select::make('status')
                            ->label('حالة التسجيل')
                            ->options(
                                collect(EnrollmentStatus::cases())
                                    ->mapWithKeys(fn (EnrollmentStatus $s) => [$s->value => $s->label()])
                                    ->toArray()
                            )
                            ->default(EnrollmentStatus::Pending->value)
                            ->required()
                            ->native(true)
                            ->live()
                            ->helperText('القبول والرفض من الإدارة أو المدرب المختص'),
                    ]),
            ]);
    }
}
