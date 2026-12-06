<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\{Toy, User};

/**
 * Политика доступа к коллекционным фигуркам.
 *
 * Определяет права владельцев фигурок и администраторов.
 */
class ToyPolicy
{
    /**
     * Проверяет право пользователя на просмотр списка фигурок в админке.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на просмотр профиля фигурки.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Toy $toy Фигурка, профиль которой пользователь пытается просмотреть.
     * @return bool true, если фигурка принадлежит пользователю.
     */
    public function view(User $user, Toy $toy): bool
    {
        return $toy->user_id === $user->id;
    }

    /**
     * Проверяет право пользователя на мягкое удаление фигурки.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Toy $toy Фигурка, которую предполагается удалить.
     * @return bool true, если пользователь является администратором.
     */
    public function delete(User $user, Toy $toy): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на восстановление удалённой фигурки.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param Toy $toy Удалённая фигурка, которую предполагается восстановить.
     * @return bool true, если пользователь является администратором.
     */
    public function restore(User $user, Toy $toy): bool
    {
        return $user->isAdmin();
    }
}
