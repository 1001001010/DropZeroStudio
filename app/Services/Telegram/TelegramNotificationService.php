<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotificationService
{
    public function __construct(
        private readonly TelegramApiService $telegram
    ) {
    }

    public function send(string $message): bool
    {
        try {
            $this->telegram->sendMessage($message);

            return true;
        } catch (Throwable $exception) {
            Log::error('Telegram notification failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function systemAlert(string $component, string $message): bool
    {
        return $this->send(
            "⚠️ DropZeroStudio — системное уведомление\n\n"
            . "Компонент: {$component}\n"
            . "Описание: {$message}"
        );
    }

    public function systemRecovery(string $component, string $message): bool
    {
        return $this->send(
            "✅ DropZeroStudio — компонент восстановлен\n\n"
            . "Компонент: {$component}\n"
            . "Описание: {$message}"
        );
    }

    public function backupCompleted(string $fileName, string $size): bool
    {
        return $this->send(
            "💾 DropZeroStudio — резервная копия создана\n\n"
            . "Файл: {$fileName}\n"
            . "Размер: {$size}"
        );
    }

    public function backupFailed(string $message): bool
    {
        return $this->systemAlert('Резервное копирование', $message);
    }
}