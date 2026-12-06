<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    /** Платёж ожидает подтверждения. */
    case Pending = 'pending';

    /** Оплата успешно проведена. */
    case Paid = 'paid';

    /** Платёж завершился ошибкой. */
    case Failed = 'failed';

    /** Средства полностью возвращены. */
    case Refunded = 'refunded';

    /** Выполнен частичный возврат средств. */
    case PartiallyRefunded = 'partially_refunded';

    /**
     * Возвращает человекочитаемое название статуса.
     *
     * @return string Название статуса на русском языке.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает оплаты',
            self::Paid => 'Оплачен',
            self::Failed => 'Ошибка оплаты',
            self::Refunded => 'Возвращён',
            self::PartiallyRefunded => 'Частичный возврат',
        };
    }

    /**
     * Возвращает семантический цвет статуса для интерфейса.
     *
     * @return string Название цветового варианта интерфейса.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'destructive',
            self::Refunded => 'secondary',
            self::PartiallyRefunded => 'info',
        };
    }

    /**
     * Проверяет, подтверждена ли оплата.
     *
     * @return bool true, если оплата проведена полностью или частично возвращена.
     */
    public function isSuccessful(): bool
    {
        return $this === self::Paid
            || $this === self::PartiallyRefunded;
    }

    /**
     * Проверяет, допускает ли статус возврат средств.
     *
     * @return bool true, если платёж оплачен или частично возвращён.
     */
    public function canBeRefunded(): bool
    {
        return $this === self::Paid
            || $this === self::PartiallyRefunded;
    }
}