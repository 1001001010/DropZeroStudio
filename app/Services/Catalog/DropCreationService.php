<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Drop;
use App\Services\Toys\ToyGenerationService;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Сервис создания дропа.
 *
 * Координирует создание дропа, генерацию игрушек
 * и формирование PDF-карточек в рамках одной операции.
 */
class DropCreationService
{
    public function __construct(
        private readonly ToyGenerationService $toyGenerationService,
        private readonly DropCardPdfService $pdfService,
    ) {
    }

    /**
     * Создаёт дроп, связанные игрушки и PDF-карточки.
     *
     * При ошибке транзакция базы данных откатывается,
     * а уже сохранённый PDF удаляется.
     *
     * @param array $data Проверенные данные нового дропа.
     *
     * @return Drop Созданный дроп.
     *
     * @throws Throwable Если создание дропа или карточек завершилось ошибкой.
     */
    public function create(array $data): Drop
    {
        $pdfPath = null;

        try {
            return DB::transaction(function () use ($data, &$pdfPath): Drop {
                // Создаём дроп.
                $drop = Drop::create($data);

                // Создаём игрушки и получаем секреты для PDF.
                $generatedToys = $this->toyGenerationService->generate($drop);

                // Загружаем данные персонажа для PDF.
                $drop->load('skin');

                // Формируем и сохраняем PDF-карточки.
                $pdfPath = $this->pdfService->generateAndStore(
                    $drop,
                    $generatedToys,
                );

                // Освобождаем открытые секреты после формирования PDF.
                unset($generatedToys);

                return $drop;
            });
        } catch (Throwable $exception) {
            // Удаляем PDF, если транзакция базы данных завершилась ошибкой.
            if ($pdfPath !== null) {
                $this->pdfService->delete($pdfPath);
            }

            throw $exception;
        }
    }
}