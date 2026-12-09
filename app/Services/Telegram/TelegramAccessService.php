<?php

namespace App\Services\Telegram;

class TelegramAccessService
{
    /**
     * Проверяет, входит ли Telegram User ID в список администраторов.
     */
    public function isAdmin(int|string|null $userId): bool
    {
        if (!is_numeric($userId)) {
            return false;
        }

        $adminIds = config('services.telegram.admin_ids', []);

        if (!is_array($adminIds)) {
            return false;
        }

        foreach ($adminIds as $adminId) {
            if (
                is_numeric($adminId)
                && (string) $userId === (string) $adminId
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Проверяет, является ли чат административной группой.
     */
    public function isAdminGroup(int|string|null $chatId): bool
    {
        if (!is_numeric($chatId)) {
            return false;
        }

        $groupId = config('services.telegram.admin_group_id');

        return is_numeric($groupId)
            && (string) $chatId === (string) $groupId;
    }

    /**
     * Проверяет секрет webhook, переданный Telegram.
     */
    public function isValidWebhookSecret(?string $secret): bool
    {
        $expectedSecret = config('services.telegram.webhook_secret');

        if (
            !is_string($expectedSecret)
            || $expectedSecret === ''
            || !is_string($secret)
        ) {
            return false;
        }

        return hash_equals($expectedSecret, $secret);
    }
}