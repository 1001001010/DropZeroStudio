<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\{OrderPayment, User};

/**
 * Политика доступа к оплатам заказов.
 *
 * Определяет права на создание и изменение информации об оплатах.
 */
class OrderPaymentPolicy
{
    /**
     * Проверяет право пользователя на создание оплаты.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на изменение оплаты.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param OrderPayment $orderPayment Оплата, данные которой предполагается изменить.
     * @return bool true, если пользователь является администратором.
     */
    public function update(User $user, OrderPayment $orderPayment): bool
    {
        return $user->isAdmin();
    }
}