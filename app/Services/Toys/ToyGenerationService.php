<?php

declare(strict_types=1);

namespace App\Services\Toys;

use App\Models\Drop;
use Illuminate\Support\Facades\Hash;

/**
 * Сервис генерации игрушек для дропа.
 *
 * Создаёт записи игрушек, генерирует уникальные коды и секреты,
 * сохраняет хеши секретов и возвращает открытые секреты
 * для последующего формирования PDF-карточек.
 */
class ToyGenerationService
{
    public function __construct(
        private readonly ToyCredentialGenerator $generator,
    ) {
    }

    /**
     * Создаёт все игрушки для указанного дропа.
     *
     * @param Drop $drop Дроп, для которого создаются игрушки.
     *
     * @return array<int, array{
     *     number: int,
     *     code: string,
     *     secret: string
     * }> Данные игрушек для формирования PDF-карточек.
     */
    public function generate(Drop $drop): array
    {
        $toyStatus = $drop->status === 'on_sale'
            ? 'available'
            : 'produced';

        $generatedToys = [];

        for ($number = 1; $number <= $drop->edition_size; $number++) {
            $code = $this->generator->generateCode();
            $secret = $this->generator->generateSecret();

            $drop->toys()->create([
                'code' => $code,
                'secret_hash' => Hash::make($secret),
                'number' => $number,
                'status' => $toyStatus,
            ]);

            $generatedToys[] = [
                'number' => $number,
                'code' => $code,
                'secret' => $secret,
            ];
        }

        return $generatedToys;
    }
}