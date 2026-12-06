<?php

declare(strict_types=1);

namespace App\Enums;

enum ShipmentStatus: string
{
    /** Отправление ещё не создано. */
    case NotShipped = 'not_shipped';

    /** Заказ готовится к отправке. */
    case Preparing = 'preparing';

    /** Отправление находится в пути. */
    case InTransit = 'in_transit';

    /** Покупатель получил отправление. */
    case Delivered = 'delivered';

    /** Отправление возвращено отправителю. */
    case Returned = 'returned';

    /**
     * Возвращает человекочитаемое название статуса отправления.
     *
     * @return string Название статуса на русском языке.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotShipped => 'Не отправлен',
            self::Preparing => 'Подготовка',
            self::InTransit => 'В пути',
            self::Delivered => 'Доставлен',
            self::Returned => 'Возвращён',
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
            self::NotShipped => 'secondary',
            self::Preparing => 'warning',
            self::InTransit => 'info',
            self::Delivered => 'success',
            self::Returned => 'destructive',
        };
    }

    /**
     * Проверяет, завершён ли процесс доставки.
     *
     * @return bool true, если отправление доставлено или возвращено отправителю.
     */
    public function isFinal(): bool
    {
        return $this === self::Delivered
            || $this === self::Returned;
    }
}