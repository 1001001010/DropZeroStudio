<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\{Order, User};

/**
 * Политика доступа к заказам.
 *
 * Определяет права на просмотр списка, просмотр отдельных заказов
 * и создание заказов в административной панели.
 */
class OrderPolicy
{
    /**
     * Проверяет право пользователя на просмотр списка заказов.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на просмотр заказа.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Order $order Заказ, который пользователь пытается просмотреть.
     * @return bool true, если пользователь является администратором.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на создание заказа.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
