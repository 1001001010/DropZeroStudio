<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\{Drop, User};

/**
 * Политика доступа к дропам.
 *
 * Определяет права на просмотр списка, создание,
 * изменение и удаление дропов.
 */
class DropPolicy
{
    /**
     * Проверяет право пользователя на просмотр списка дропов.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на создание дропа.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на изменение дропа.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Drop $drop Дроп, данные которого предполагается изменить.
     * @return bool true, если пользователь является администратором.
     */
    public function update(User $user, Drop $drop): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на мягкое удаление дропа.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Drop $drop Дроп, который предполагается удалить.
     * @return bool true, если пользователь является администратором.
     */
    public function delete(User $user, Drop $drop): bool
    {
        return $user->isAdmin();
    }
}