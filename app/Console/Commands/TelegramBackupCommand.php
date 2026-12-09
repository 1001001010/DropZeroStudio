<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;

class TelegramBackupCommand extends Command
{
    protected $signature = 'backup:telegram';

    protected $description = 'Create a database backup and send it to Telegram';

    public function __construct(
        private readonly TelegramApiService $telegram
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $backupName = config('backup.backup.name');
        $disks = config('backup.backup.destination.disks', []);

        if (!is_string($backupName) || $backupName === '' || empty($disks)) {
            $this->error('Backup name or destination disk is not configured.');

            return self::FAILURE;
        }

        $diskName = $disks[0];

        $destination = BackupDestination::create(
            $diskName,
            $backupName
        );

        $previousBackupPath = $destination->newestBackup()?->path();

        try {
            $this->info('Starting database backup...');

            $exitCode = $this->call('backup:run', [
                '--only-db' => true,
                '--disable-notifications' => true,
            ]);

            if ($exitCode !== self::SUCCESS) {
                $this->error('Database backup creation failed.');

                return self::FAILURE;
            }

            $backup = $destination->fresh()->newestBackup();

            if (
                $backup === null
                || !$backup->exists()
                || $backup->path() === $previousBackupPath
            ) {
                $this->error('New backup archive could not be identified.');

                return self::FAILURE;
            }

            $filePath = Storage::disk($diskName)->path($backup->path());

            if (!is_file($filePath) || !is_readable($filePath)) {
                $this->error('Backup archive is not accessible.');

                return self::FAILURE;
            }

            $size = filesize($filePath);
            $checksum = hash_file('sha256', $filePath);

            if ($size === false || $checksum === false) {
                $this->error('Unable to calculate backup metadata.');

                return self::FAILURE;
            }


            $caption = implode("\n", [
                "🖤 <b>DROPZERO STUDIO</b>",
                "<b>Резервная копия базы данных</b>",
                "",
                "━━━━━━━━━━━━━━",
                "📅 <b>Дата:</b> " . $backup->date()->format('d.m.Y H:i:s'),
                "📦 <b>Размер:</b> " . number_format($size / 1024, 2, '.', ' ') . " KB",
                "",
                "🔐 <b>SHA-256:</b>",
                "<code>" . $checksum . "</code>",
                "━━━━━━━━━━━━━━",
                "✅ <b>Резервная копия создана успешно</b>",
            ]);


            $this->info('Sending backup to Telegram...');

            $response = $this->telegram->sendDocument(
                $filePath,
                $caption
            );

            if (!($response['ok'] ?? false)) {
                $this->error('Telegram did not confirm backup delivery. Local archive was kept.');

                return self::FAILURE;
            }

            $this->info('Backup successfully sent to Telegram.');

            $backup->delete();

            if ($backup->exists()) {
                $this->warn(
                    'Telegram copy exists, but local archive could not be deleted: ' . $backup->path()
                );

                return self::SUCCESS;
            }

            $this->info('Temporary local archive deleted.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);

            $this->error('Backup operation failed: ' . $exception->getMessage());
            $this->warn('The local archive will not be deleted automatically.');

            return self::FAILURE;
        }
    }
}
