<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Role;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('الاسم الكامل')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('البريد الإلكتروني')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),

                TextInput::make('phone')
                    ->label('رقم الهاتف')
                    ->tel()
                    ->maxLength(30),

                Select::make('role_id')
                    ->label('الدور')
                    ->options(fn () => Role::pluck('name', 'id')
                        ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
                        ->all())
                    ->required()
                    ->native(true)
                    ->live(),

                TextInput::make('password')
                    ->label('كلمة المرور')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->minLength(8)
                    ->helperText('اتركها فارغة لعدم التغيير عند التعديل'),

                Select::make('is_active')
                    ->label('حالة الحساب')
                    ->options([
                        '1' => 'مفعل',
                        '0' => 'معطل',
                    ])
                    ->default('1')
                    ->required()
                    ->native(true)
                    ->live(),
            ])
            ->columns(2);
    }
}
