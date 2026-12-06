<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;

use App\Models\Skin;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class PublicCollectionController extends Controller
{
    public function index(): Response
    {
        $skins = Skin::query()
            ->where('is_active', true)
            ->withCount([
                'drops as drops_count',
            ])
            ->with([
                'drops' => function ($query) {
                    $query
                        ->whereNotNull('sale_started_at')
                        ->whereDate('sale_started_at', '<=', today())
                        ->withCount([
                            'toys as available_toys_count' => fn(Builder $query) =>
                                $query->where('status', 'available'),
                        ])
                        ->orderByDesc('sale_started_at');
                },
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Skin $skin) {
                $availableCount = $skin->drops->sum('available_toys_count');

                $isOnSale = $skin->drops->contains(function ($drop) {
                    return (
                        (!$drop->sale_ended_at || $drop->sale_ended_at->gte(today()))
                        && $drop->available_toys_count > 0
                    );
                });

                return [
                    'name' => $skin->name,
                    'slug' => $skin->slug,
                    'description' => $skin->description,
                    'preview_image' => $skin->preview_image,
                    'drops_count' => $skin->drops_count,
                    'available_toys_count' => $availableCount,
                    'status' => $isOnSale
                        ? 'В продаже'
                        : ($skin->drops->isNotEmpty()
                            ? 'Продажи завершены'
                            : 'Скоро'),
                ];
            });

        return Inertia::render('collection/index', [
            'characters' => $skins,
        ]);
    }


    public function show(Skin $skin): Response
    {
        abort_unless($skin->is_active, 404);

        $today = today();

        $skin->load([
            'drops' => function ($query) use ($today) {
                $query
                    ->whereNotNull('sale_started_at')
                    ->whereDate('sale_started_at', '<=', $today)
                    ->withCount([
                        'toys as available_toys_count' => fn($query) =>
                            $query->where('status', 'available'),

                        'toys as sold_toys_count' => fn($query) =>
                            $query->where('status', 'sold'),
                    ])
                    ->orderByDesc('sale_started_at');
            },
        ]);

        $drops = $skin->drops->map(function ($drop) use ($today) {
            $availableCount = (int) $drop->available_toys_count;

            $isOnSale = (
                (!$drop->sale_ended_at || $drop->sale_ended_at->gte($today))
                && $availableCount > 0
            );

            return [
                'id' => $drop->id,
                'name' => $drop->name,
                'edition_size' => $drop->edition_size,
                'price' => $drop->price,
                'sale_started_at' => $drop->sale_started_at?->toDateString(),
                'sale_ended_at' => $drop->sale_ended_at?->toDateString(),
                'available_toys_count' => $availableCount,
                'sold_toys_count' => (int) $drop->sold_toys_count,
                'status' => $isOnSale
                    ? 'В продаже'
                    : ($availableCount > 0 ? 'Продажи завершены' : 'Распродано'),
            ];
        });

        $availableCount = $drops->sum('available_toys_count');

        $isOnSale = $drops->contains(
            fn(array $drop) => $drop['status'] === 'В продаже'
        );

        return Inertia::render('characters/show', [
            'character' => [
                'name' => $skin->name,
                'slug' => $skin->slug,
                'description' => $skin->description,
                'model_path' => $skin->model_path,
                'preview_image_url' => $skin->preview_image
                    ? url('storage/' . $skin->preview_image)
                    : null,
                'primary_color' => $skin->primary_color,
                'secondary_color' => $skin->secondary_color,
                'accent_color' => $skin->accent_color,
                'status' => $isOnSale
                    ? 'В продаже'
                    : ($drops->isEmpty() ? 'Скоро' : 'Продажи завершены'),
                'drops' => $drops->values(),
            ],
        ]);
    }

}