<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    /** Заказ создан и ожидает обработки. */
    case Pending = 'pending';

    /** Заказ принят администратором. */
    case Accepted = 'accepted';

    /** Заказ находится в процессе сборки. */
    case Processing = 'processing';

    /** Заказ передан службе доставки. */
    case Shipped = 'shipped';

    /** Заказ успешно завершён. */
    case Completed = 'completed';

    /** Заказ отменён. */
    case Cancelled = 'cancelled';

    /**
     * Возвращает человекочитаемое название статуса заказа.
     *
     * @return string Название статуса на русском языке.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает обработки',
            self::Accepted => 'Принят',
            self::Processing => 'Собирается',
            self::Shipped => 'Отправлен',
            self::Completed => 'Завершён',
            self::Cancelled => 'Отменён',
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
            self::Accepted => 'info',
            self::Processing => 'secondary',
            self::Shipped => 'default',
            self::Completed => 'success',
            self::Cancelled => 'destructive',
        };
    }

    /**
     * Проверяет, является ли статус конечным.
     *
     * Конечные статусы не предполагают дальнейших переходов.
     *
     * @return bool true, если заказ завершён или отменён.
     */
    public function isFinal(): bool
    {
        return match ($this) {
            self::Completed,
            self::Cancelled => true,

            default => false,
        };
    }

    /**
     * Возвращает список статусов, в которые разрешён переход
     * из текущего состояния заказа.
     *
     * Определяет только допустимую последовательность переходов.
     * Дополнительные бизнес-условия проверяются на уровне сервиса.
     *
     * Например, передача заказа в доставку может требовать
     * предварительного подтверждения оплаты.
     *
     * @return list<self> Список допустимых следующих статусов.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [
                self::Accepted,
                self::Cancelled,
            ],

            self::Accepted => [
                self::Processing,
                self::Cancelled,
            ],

            self::Processing => [
                self::Shipped,
                self::Cancelled,
            ],

            self::Shipped => [
                self::Completed,
            ],

            self::Completed,
            self::Cancelled => [],
        };
    }

    /**
     * Проверяет, разрешён ли переход из текущего статуса
     * в указанный статус.
     *
     * @param self $status Статус, в который предполагается перевести заказ.
     *
     * @return bool true, если переход разрешён.
     */
    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }
}