<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramApiService;
use App\Services\Telegram\TelegramUpdateHandler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramPollCommand extends Command
{
    protected $signature = 'telegram:poll';

    protected $description = 'Listen for Telegram bot updates using long polling';

    public function handle(
        TelegramApiService $telegram,
        TelegramUpdateHandler $handler,
    ): int {
        $offset = 0;

        $this->info('Telegram Long Polling started.');

        while (true) {
            try {
                $updates = $telegram->getUpdates($offset, 30);

                foreach ($updates as $update) {
                    if (!is_array($update)) {
                        continue;
                    }

                    $updateId = $update['update_id'] ?? null;

                    if (!is_numeric($updateId)) {
                        continue;
                    }

                    $offset = (int) $updateId + 1;

                    try {
                        $handler->handle($update);
                    } catch (Throwable $exception) {
                        Log::error('Telegram update handling failed.', [
                            'update_id' => $updateId,
                            'exception' => $exception->getMessage(),
                        ]);

                        $this->error(
                            "Failed to process update {$updateId}."
                        );
                    }
                }
            } catch (Throwable $exception) {
                Log::error('Telegram polling request failed.', [
                    'exception' => $exception->getMessage(),
                ]);

                $this->warn(
                    'Telegram connection failed. Retrying in 5 seconds...'
                );

                sleep(5);
            }
        }

        return self::SUCCESS;
    }
}