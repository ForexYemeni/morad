<?php

namespace App\Filament\Resources\PaymentWallets\Pages;

use App\Filament\Resources\PaymentWallets\PaymentWalletResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentWallets extends ListRecords
{
    protected static string $resource = PaymentWalletResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
