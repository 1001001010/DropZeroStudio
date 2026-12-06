<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\{LegalDocument, User};

/**
 * Политика доступа к юридическим документам.
 *
 * Определяет права на просмотр документов и управление их редакциями.
 */
class LegalDocumentPolicy
{
    /**
     * Проверяет право пользователя на просмотр списка документов.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на создание редакции документа.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @return bool true, если пользователь является администратором.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Проверяет право пользователя на изменение редакций документа.
     *
     * @param User $user Пользователь, запрашивающий доступ.
     * @param LegalDocument $legalDocument Документ, редакции которого предполагается изменить.
     * @return bool true, если пользователь является администратором.
     */
    public function update(User $user, LegalDocument $legalDocument): bool
    {
        return $user->isAdmin();
    }
}