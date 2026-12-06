<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\{Skin, User};

/**
 * Политика доступа к скинам.
 *
 * Определяет права на просмотр, создание, изменение,
 * мягкое удаление и восстановление скинов.
 */
class SkinPolicy
{
    /**
     * Проверяет право пользователя на просмотр списка скинов.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на создание скина.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на изменение скина.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Skin $skin Скин, данные которого предполагается изменить.
     * @return bool true, если пользователь является администратором.
     */
    public function update(User $user, Skin $skin): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на мягкое удаление скина.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Skin $skin Скин, который предполагается удалить.
     * @return bool true, если пользователь является администратором.
     */
    public function delete(User $user, Skin $skin): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на восстановление удалённого скина.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Skin $skin Удалённый скин, который предполагается восстановить.
     * @return bool true, если пользователь является администратором.
     */
    public function restore(User $user, Skin $skin): bool
    {
        return $user->isAdmin();
    }

    /**
     * Запрещает безвозвратное удаление скина.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Skin $skin Скин, который предполагается удалить безвозвратно.
     * @return bool Всегда false, поскольку полное удаление запрещено.
     */
    public function forceDelete(User $user, Skin $skin): bool
    {
        return false;
    }
}
