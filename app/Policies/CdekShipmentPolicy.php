<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\{OrderShipment, User};

/**
 * Политика доступа к отправлениям CDEK.
 *
 * Определяет права на создание, синхронизацию и удаление отправлений.
 */
class CdekShipmentPolicy
{
    /**
     * Проверяет право пользователя на создание отправления.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на синхронизацию отправления.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param OrderShipment $orderShipment Отправление, которое предполагается синхронизировать.
     * @return bool true, если пользователь является администратором.
     */
    public function update(User $user, OrderShipment $orderShipment): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на удаление отправления.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param OrderShipment $orderShipment Отправление, которое предполагается удалить.
     * @return bool true, если пользователь является администратором.
     */
    public function delete(User $user, OrderShipment $orderShipment): bool
    {
        return $user->isAdmin();
    }
}
