<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Manual = 'manual';
    case BankTransfer = 'bank_transfer';
    case Card = 'card';
    case Cash = 'cash';
    case Crypto = 'crypto';

    /**
     * Возвращает человекочитаемое название способа оплаты.
     *
     * @return string Название способа оплаты на русском языке.
     */
    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Вручную',
            self::BankTransfer => 'Банковский перевод',
            self::Card => 'Банковская карта',
            self::Cash => 'Наличные',
            self::Crypto => 'Криптовалюта',
        };
    }
}
