<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use App\Models\Drop;
use App\Models\Skin;
use App\Models\Toy;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

class HomePageService
{
    /**
     * Подготавливает данные для публичной главной страницы.
     *
     * @return array{
     *     stats: array<int, array{value: int|string, label: string}>,
     *     latestDrop: array{name: string, edition_size: int}|null,
     *     characters: array<int, array{
     *         id: int,
     *         name: string,
     *         slug: string,
     *         description: ?string,
     *         image: ?string
     *     }>
     * }
     */
    public function getPageData(): array
    {
        $stats = [
            [
                'value' => Toy::query()
                    ->where('status', 'sold')
                    ->count(),
                'label' => 'Коллекционеров',
            ],
            [
                'value' => Skin::query()
                    ->where('is_active', true)
                    ->count(),
                'label' => 'Дизайнов',
            ],
            [
                'value' => '100%',
                'label' => 'Уникальные персонажи',
            ],
        ];

        $latestDrop = Drop::query()
            ->latest('created_at')
            ->first(['name', 'edition_size']);

        /** @var EloquentCollection<int, Skin> $skins */
        $skins = Skin::query()
            ->where('is_active', true)
            ->latest('created_at')
            ->limit(3)
            ->get([
                'id',
                'name',
                'slug',
                'description',
                'preview_image',
            ]);

        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk('public');

        $characters = $skins
            ->map(fn(Skin $skin): array => [
                'id' => $skin->id,
                'name' => $skin->name,
                'slug' => $skin->slug,
                'description' => $skin->description,
                'image' => $skin->preview_image
                    ? $storage->url($skin->preview_image)
                    : null,
            ])
            ->values()
            ->all();

        return [
            'stats' => $stats,

            'latestDrop' => $latestDrop
                ? [
                    'name' => $latestDrop->name,
                    'edition_size' => $latestDrop->edition_size,
                ]
                : null,

            'characters' => $characters,
        ];
    }
}