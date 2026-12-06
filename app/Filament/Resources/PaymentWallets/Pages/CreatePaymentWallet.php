<?php

namespace App\Filament\Resources\PaymentWallets\Pages;

use App\Filament\Resources\PaymentWallets\PaymentWalletResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentWallet extends CreateRecord
{
    protected static string $resource = PaymentWalletResource::class;
}
