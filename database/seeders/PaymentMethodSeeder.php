<?php

namespace Database\Seeders;

use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            [
                'code' => 'efectivo',
                'name' => 'Efectivo',
                'type' => PaymentMethodType::Cash,
                'icon' => 'bi-cash-coin',
                'sort_order' => 1,
                'translations' => ['en' => 'Cash', 'ko' => '현금'],
            ],
            [
                'code' => 'tarjeta',
                'name' => 'Tarjeta',
                'type' => PaymentMethodType::Card,
                'icon' => 'bi-credit-card',
                'sort_order' => 2,
                'translations' => ['en' => 'Card', 'ko' => '카드'],
            ],
            [
                'code' => 'pix',
                'name' => 'PIX',
                'type' => PaymentMethodType::Pix,
                'icon' => 'bi-qr-code',
                'sort_order' => 3,
                'translations' => ['en' => 'PIX', 'ko' => 'PIX'],
            ],
            [
                'code' => 'transferencia',
                'name' => 'Transferencia',
                'type' => PaymentMethodType::Transfer,
                'requires_reference' => true,
                'icon' => 'bi-bank',
                'sort_order' => 4,
                'translations' => ['en' => 'Bank transfer', 'ko' => '송금'],
            ],
            [
                'code' => 'otro',
                'name' => 'Otro',
                'type' => PaymentMethodType::Other,
                'icon' => 'bi-three-dots',
                'sort_order' => 5,
                'translations' => ['en' => 'Other', 'ko' => '기타'],
            ],
        ];

        foreach ($methods as $data) {
            $translations = $data['translations'];
            unset($data['translations']);

            $method = PaymentMethod::query()->firstOrCreate(
                ['code' => $data['code']],
                $data,
            );

            $method->syncTranslations(['name' => $translations]);
        }
    }
}
