<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Drop;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Throwable;

class DropCardPdfService
{
    private const WEBSITE_URL = 'https://dropzerostudio.ru/';

    /**
     * Формирует и сохраняет PDF-карточки дропа.
     *
     * @param array<int, array{
     *     number: int,
     *     code: string,
     *     secret: string
     * }> $toys
     */
    public function generateAndStore(Drop $drop, array $toys): string
    {
        $disk = Storage::disk('local');

        $pdfPath = "private/drop-cards/drop-{$drop->id}.pdf";

        $qrPath = sprintf(
            'private/drop-cards/tmp/qr-%s.svg',
            bin2hex(random_bytes(8))
        );

        $imagePath = null;
        $previewImage = $drop->skin?->preview_image;

        if (
            $previewImage &&
            Storage::disk('public')->exists($previewImage)
        ) {
            $imagePath = Storage::disk('public')->path($previewImage);
        }

        try {
            // Создаём временный SVG-файл QR-кода.
            $qrCodeSvg = QrCode::format('svg')
                ->size(300)
                ->margin(1)
                ->generate(self::WEBSITE_URL);

            if (!$disk->put($qrPath, $qrCodeSvg)) {
                throw new RuntimeException(
                    'Не удалось создать QR-код.'
                );
            }

            $pdf = Pdf::loadView('pdf.toy-cards', [
                'toys' => $toys,
                'editionSize' => $drop->edition_size,
                'characterName' => $drop->skin?->name,
                'imagePath' => $imagePath,
                'qrCodePath' => $disk->path($qrPath),
            ])->setPaper([0, 0, 255.12, 354.33]);

            $output = $pdf->output();

            if (!$disk->put($pdfPath, $output)) {
                throw new RuntimeException(
                    'Не удалось сохранить PDF-карточки.'
                );
            }

            return $pdfPath;
        } catch (Throwable $exception) {
            $disk->delete($pdfPath);

            throw $exception;
        } finally {
            // Временный QR больше не нужен после формирования PDF.
            $disk->delete($qrPath);
        }
    }

    /**
     * Удаляет PDF-карточки дропа.
     */
    public function delete(string $path): void
    {
        Storage::disk('local')->delete($path);
    }
}
