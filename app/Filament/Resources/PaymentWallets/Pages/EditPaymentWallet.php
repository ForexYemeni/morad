<?php

namespace App\Filament\Resources\PaymentWallets\Pages;

use App\Filament\Resources\PaymentWallets\PaymentWalletResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentWallet extends EditRecord
{
    protected static string $resource = PaymentWalletResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
