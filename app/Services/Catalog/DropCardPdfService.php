<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Drop;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Сервис формирования PDF-карточек игрушек.
 *
 * Использует данные дропа и сгенерированные секреты,
 * формирует PDF и сохраняет его в приватное хранилище.
 */
class DropCardPdfService
{
    /**
     * Формирует и сохраняет PDF-карточки дропа.
     *
     * @param Drop $drop Дроп с загруженной связью skin.
     * @param array<int, array{
     *     number: int,
     *     code: string,
     *     secret: string
     * }> $toys Данные игрушек с открытыми секретами.
     *
     * @return string Путь к сохранённому PDF-файлу.
     *
     * @throws RuntimeException Если PDF не удалось сохранить.
     * @throws Throwable Если при формировании PDF произошла ошибка.
     */
    public function generateAndStore(Drop $drop, array $toys): string
    {
        $pdfPath = "private/drop-cards/drop-{$drop->id}.pdf";

        $imagePath = null;
        $previewImage = $drop->skin?->preview_image;

        if (
            $previewImage &&
            Storage::disk('public')->exists($previewImage)
        ) {
            $imagePath = Storage::disk('public')->path($previewImage);
        }

        try {
            $pdf = Pdf::loadView('pdf.toy-cards', [
                'toys' => $toys,
                'editionSize' => $drop->edition_size,
                'characterName' => $drop->skin?->name,
                'imagePath' => $imagePath,
            ])->setPaper([0, 0, 255.12, 354.33]);

            if (!Storage::disk('local')->put($pdfPath, $pdf->output())) {
                throw new RuntimeException(
                    'Не удалось сохранить PDF-карточки.',
                );
            }

            return $pdfPath;
        } catch (Throwable $exception) {
            // Удаляем файл, если формирование или сохранение завершилось ошибкой.
            Storage::disk('local')->delete($pdfPath);

            throw $exception;
        }
    }

    /**
     * Удаляет PDF-карточки дропа.
     *
     * @param string $path Путь к PDF-файлу в приватном хранилище.
     *
     * @return void
     */
    public function delete(string $path): void
    {
        Storage::disk('local')->delete($path);
    }
}