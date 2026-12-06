<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ReviewPayment;
use App\Models\Payment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'المدفوعات';

    protected static ?string $modelLabel = 'دفعة';

    protected static ?string $pluralModelLabel = 'المدفوعات';

    protected static ?int $navigationSort = 7;

    public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table
    {
        return $table
            ->columns([
                \Filament\Tables\Columns\TextColumn::make('user.name')
                    ->label('الطالب')
                    ->searchable()
                    ->weight('semibold'),
                \Filament\Tables\Columns\TextColumn::make('course.title')
                    ->label('الدورة')
                    ->limit(30),
                \Filament\Tables\Columns\TextColumn::make('amount')
                    ->label('المبلغ')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 0) . ' ر.ي'),
                \Filament\Tables\Columns\TextColumn::make('wallet.name')
                    ->label('المحفظة')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                \Filament\Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),
                \Filament\Tables\Columns\TextColumn::make('created_at')
                    ->label('أُرسلت')
                    ->dateTime('Y/m/d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options([
                        'pending' => 'قيد المراجعة',
                        'approved' => 'مقبول',
                        'rejected' => 'مرفوض',
                    ]),
            ])
            ->actions([
                \Filament\Actions\Action::make('review')
                    ->label('مراجعة')
                    ->icon('heroicon-o-eye')
                    ->color('primary')
                    ->url(fn ($record): string => static::getUrl('review', ['record' => $record])),
            ])
            ->searchOnBlur();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'review' => ReviewPayment::route('/{record}/review'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'course', 'wallet', 'reviewer']);
    }
}
