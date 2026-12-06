<?php

namespace App\Filament\Resources\PaymentWallets;

use App\Filament\Resources\PaymentWallets\Pages\CreatePaymentWallet;
use App\Filament\Resources\PaymentWallets\Pages\EditPaymentWallet;
use App\Filament\Resources\PaymentWallets\Pages\ListPaymentWallets;
use App\Models\PaymentWallet;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentWalletResource extends Resource
{
    protected static ?string $model = PaymentWallet::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static ?string $navigationLabel = 'محافظ الدفع';

    protected static ?string $modelLabel = 'محفظة';

    protected static ?string $pluralModelLabel = 'محافظ الدفع';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('محفظة دفع')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('الاسم')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('مثال: محفظة اليمن موبايل'),

                        TextInput::make('number')
                            ->label('رقم المحفظة / الحساب')
                            ->required()
                            ->maxLength(50)
                            ->extraInputAttributes(['dir' => 'ltr']),

                        TextInput::make('provider')
                            ->label('المزود')
                            ->maxLength(100)
                            ->placeholder('يمن موبايل / واي / بنك…'),

                        TextInput::make('sort_order')
                            ->label('الترتيب')
                            ->numeric()
                            ->default(0),

                        Toggle::make('is_active')
                            ->label('نشطة (تظهر للطلاب)')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('الاسم')->searchable()->weight('semibold'),
                Tables\Columns\TextColumn::make('number')->label('الرقم')->badge()->color('info'),
                Tables\Columns\TextColumn::make('provider')->label('المزود')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')->label('نشطة')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('الترتيب')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->actions([
                \Filament\Actions\EditAction::make()->label('تعديل'),
            ])
            ->searchOnBlur();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentWallets::route('/'),
            'create' => CreatePaymentWallet::route('/create'),
            'edit' => EditPaymentWallet::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->orderBy('sort_order')->orderBy('id');
    }
}
