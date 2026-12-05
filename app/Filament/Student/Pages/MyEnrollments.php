<?php

namespace App\Filament\Student\Pages;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * تسجيلاتي — عرض حالة كل تسجيل للطالب.
 */
class MyEnrollments extends Page implements HasTable
{
    use InteractsWithTable;

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'تسجيلاتي';

    protected static ?string $title = 'تسجيلاتي';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.student.my-enrollments';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isStudent(), 403);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Enrollment::query()
                    ->where('user_id', auth()->id())
                    ->with(['course.specialty', 'course.instructor'])
                    ->latest('enrolled_at')
            )
            ->columns([
                Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->weight('semibold')
                    ->limit(35),

                Tables\Columns\TextColumn::make('course.specialty.name')
                    ->label('التخصص')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),

                Tables\Columns\TextColumn::make('enrolled_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y/m/d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('started_at')
                    ->label('بدأ الالتحاق')
                    ->dateTime('Y/m/d')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('completed_at')
                    ->label('اكتمل')
                    ->dateTime('Y/m/d')
                    ->placeholder('—'),
            ])
            ->actions([
                Action::make('cancel')
                    ->label('إلغاء التسجيل')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('إلغاء التسجيل')
                    ->modalDescription('هل أنت متأكد من إلغاء تسجيلك في هذه الدورة؟')
                    ->visible(fn (Enrollment $record): bool => in_array($record->status, [
                        EnrollmentStatus::Pending,
                        EnrollmentStatus::Approved,
                    ], true))
                    ->action(function (Enrollment $record): void {
                        app(\App\Services\EnrollmentService::class)->cancel($record);

                        \Filament\Notifications\Notification::make()
                            ->title('تم إلغاء التسجيل')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('enrolled_at', 'desc');
    }
}
