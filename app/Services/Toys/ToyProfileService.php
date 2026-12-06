<?php

declare(strict_types=1);

namespace App\Services\Toys;

use App\Models\Toy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ToyProfileService
{
    /**
     * Формирует данные личной коллекции пользователя.
     *
     *
     * @param int|string $userId Идентификатор пользователя, которому принадлежит коллекция.
     * @param string $code Уникальный код фигурки, выбранной для отображения.
     *
     * @return array{
     *     toys: array<int, array<string, mixed>>,
     *     activeToyCode: string,
     *     history: array<int, array<string, mixed>>
     * }|null Подготовленные данные профиля либо null, если фигурка не найдена.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * Если пользователь не имеет права просматривать выбранную фигурку.
     */
    public function getProfileData(int|string $userId, string $code): ?array
    {
        $toys = $this->getUserToys($userId);

        $currentToy = $toys->firstWhere('code', $code);

        if (!$currentToy) {
            return null;
        }

        Gate::authorize('view', $currentToy);

        $orderedToys = collect([$currentToy])
            ->concat(
                $toys->reject(
                    fn(Toy $toy): bool => $toy->is($currentToy),
                ),
            )
            ->values();

        return [
            'toys' => $this->formatToys($orderedToys),
            'activeToyCode' => $currentToy->code,
            'history' => $this->formatHistory($orderedToys),
        ];
    }

    /**
     * Загружает фигурки пользователя и необходимые связанные записи.
     *
     * @param int|string $userId Идентификатор владельца коллекции.
     *
     * @return Collection<int, Toy> Коллекция фигурок с загруженными связями.
     */
    private function getUserToys(int|string $userId): Collection
    {
        return Toy::query()
            ->select([
                'id',
                'user_id',
                'drop_id',
                'code',
                'number',
                'claimed_at',
            ])
            ->with([
                'drop' => fn(BelongsTo $query) => $query
                    ->withTrashed()
                    ->select([
                        'id',
                        'skin_id',
                        'name',
                        'edition_size',
                        'price',
                    ]),

                'drop.skin' => fn(BelongsTo $query) => $query
                    ->withTrashed()
                    ->select([
                        'id',
                        'name',
                        'description',
                        'model_path',
                        'primary_color',
                        'secondary_color',
                        'accent_color',
                    ]),
            ])
            ->where('user_id', $userId)
            ->get();
    }

    /**
     * Преобразует модели фигурок в структуру данных для фронтенда.
     *
     * @param Collection<int, Toy> $toys Коллекция фигурок с загруженными связями.
     *
     * @return array<int, array<string, mixed>> Массив данных фигурок для карусели.
     */
    private function formatToys(Collection $toys): array
    {
        return $toys
            ->map(function (Toy $toy): array {
                $drop = $toy->drop;
                $skin = $drop?->skin;

                return [
                    'id' => $toy->id,
                    'code' => $toy->code,
                    'number' => $toy->number,
                    'claimed_at' => $toy->claimed_at?->toISOString(),

                    'drop' => [
                        'name' => $drop?->name ?? 'Неизвестный дроп',
                        'edition_size' => $drop?->edition_size ?? 0,
                        'price' => $drop?->price ?? '0.00',

                        'skin' => [
                            'name' => $skin?->name ?? 'Персонаж DropZeroStudio',
                            'description' => $skin?->description,
                            'model_path' => $skin?->model_path,
                            'primary_color' => $skin?->primary_color,
                            'secondary_color' => $skin?->secondary_color,
                            'accent_color' => $skin?->accent_color,
                        ],
                    ],
                ];
            })
            ->all();
    }

    /**
     * Формирует историю активаций фигурок пользователя.
     *
     * @param Collection<int, Toy> $toys Коллекция фигурок пользователя.
     *
     * @return array<int, array<string, mixed>> Массив событий истории активаций.
     */
    private function formatHistory(Collection $toys): array
    {
        return $toys
            ->filter(
                fn(Toy $toy): bool => $toy->claimed_at !== null,
            )
            ->sortByDesc(
                fn(Toy $toy): int => $toy->claimed_at->getTimestamp(),
            )
            ->values()
            ->map(function (Toy $toy): array {
                $characterName = $toy->drop?->skin?->name
                    ?? 'Персонаж DropZeroStudio';

                return [
                    'id' => $toy->id,
                    'title' => 'Фигурка активирована',
                    'description' => sprintf(
                        '%s добавлен в твою коллекцию. Подлинность фигурки подтверждена.',
                        $characterName,
                    ),
                    'date' => $toy->claimed_at->format('d.m.Y'),
                    'time' => $toy->claimed_at->format('H:i'),
                    'icon' => 'fingerprint',
                ];
            })
            ->all();
    }
}
