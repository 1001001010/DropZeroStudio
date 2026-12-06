<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Cdek;

use App\Http\Controllers\Controller;
use App\Services\Cdek\CdekClient;
use Illuminate\Http\Response as HttpResponse;

class CdekOfficeImageController extends Controller
{
    public function __construct(
        private readonly CdekClient $client,
    ) {
    }

    /**
     * Возвращает фотографию пункта выдачи СДЭК.
     *
     * Получает изображение через CdekClient и передаёт его браузеру
     * с корректным MIME-типом и защитными HTTP-заголовками.
     */
    public function show(string $uuid): HttpResponse
    {
        $response = $this->client->getFile(
            "file-storage/web/object/office-photo/{$uuid}",
        );

        $contentType = $response->header('Content-Type') ?? 'application/octet-stream';

        $mimeType = strtolower(
            trim(explode(';', $contentType)[0]),
        );

        return response(
            $response->body(),
            200,
            [
                'Content-Type' => $mimeType,
                'Cache-Control' => 'public, max-age=86400',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}