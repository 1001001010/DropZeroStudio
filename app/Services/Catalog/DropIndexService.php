<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\{Drop, Skin};
use Illuminate\Database\Eloquent\Builder;

class DropIndexService
{
    /**
     * Количество дропов на одной странице.
     */
    private const PER_PAGE = 20;

    /**
     * Допустимые значения фильтра статуса.
     *
     * @var array<int, string>
     */
    private const STATUSES = [
        'all',
        'active',
        'upcoming',
        'completed',
        'deleted',
    ];

    /**
     * Подготавливает данные для страницы списка дропов.
     *
     * Выполняет поиск по названию дропа и скина, фильтрацию по статусу
     * и постраничную загрузку результатов. Статистика рассчитывается
     * отдельно и не зависит от применённых фильтров.
     *
     * @param string|null $search Поисковая строка.
     * @param string|null $status Статус для фильтрации.
     *
     * @return array{
     *     drops: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     skins: array<int, array{id: int, name: string}>,
     *     stats: array{
     *         total: int,
     *         active: int,
     *         totalQuantity: int,
     *         potentialRevenue: float
     *     },
     *     filters: array{
     *         search: string,
     *         status: string
     *     }
     * }
     */
    public function getIndexData(
        ?string $search = null,
        ?string $status = 'all',
    ): array {
        $search = trim($search ?? '');
        $status = in_array($status, self::STATUSES, true)
            ? $status
            : 'all';

        $drops = Drop::query()
            ->withTrashed()
            ->with('skin:id,name,preview_image')
            ->when(
                $search !== '',
                function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhereHas('skin', function (Builder $skinQuery) use ($search): void {
                                $skinQuery->where('name', 'like', "%{$search}%");
                            });
                    });
                },
            );

        $this->applyStatusFilter($drops, $status);

        $drops = $drops
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn(Drop $drop): array => [
                'id' => $drop->id,
                'skin_id' => $drop->skin_id,
                'skin' => $drop->skin
                    ? [
                        'id' => $drop->skin->id,
                        'name' => $drop->skin->name,
                        'preview_image' => $drop->skin->preview_image,
                    ]
                    : null,
                'name' => $drop->name,
                'edition_size' => $drop->edition_size,
                'price' => (float) $drop->price,
                'production_started_at' => $drop->production_started_at?->toDateString(),
                'production_completed_at' => $drop->production_completed_at?->toDateString(),
                'sale_started_at' => $drop->sale_started_at?->toDateString(),
                'sale_ended_at' => $drop->sale_ended_at?->toDateString(),
                'deleted_at' => $drop->deleted_at?->toISOString(),
                'status' => $drop->status,
                'status_label' => $drop->status_label,
            ]);

        $skins = Skin::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn($skin): array => [
                'id' => $skin->id,
                'name' => $skin->name,
            ])
            ->all();

        return [
            'drops' => $drops,
            'skins' => $skins,
            'stats' => $this->getStatistics(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ];
    }

    /**
     * Применяет фильтр статуса к запросу дропов.
     *
     * @param Builder $query Запрос дропов.
     * @param string $status Выбранный статус.
     *
     * @return void
     */
    private function applyStatusFilter(Builder $query, string $status): void
    {
        if ($status === 'deleted') {
            $query->onlyTrashed();

            return;
        }

        if ($status === 'all') {
            return;
        }

        $query->withoutTrashed();

        $today = today();

        match ($status) {
            'active' => $query
                ->whereNotNull('sale_started_at')
                ->whereDate('sale_started_at', '<=', $today)
                ->where(function (Builder $query) use ($today): void {
                        $query
                        ->whereNull('sale_ended_at')
                        ->orWhereDate('sale_ended_at', '>=', $today);
                    }),

            'upcoming' => $query
                ->whereNotNull('sale_started_at')
                ->whereDate('sale_started_at', '>', $today),

            'completed' => $query
                ->whereNotNull('sale_ended_at')
                ->whereDate('sale_ended_at', '<', $today),

            default => null,
        };
    }

    /**
     * Рассчитывает сводную статистику по неудалённым дропам.
     *
     * Активным считается дроп, у которого дата начала продаж наступила,
     * а дата окончания продаж ещё не наступила либо не задана.
     *
     * Потенциальная выручка рассчитывается как сумма произведений
     * размера тиража на цену каждого дропа.
     *
     * @return array{
     *     total: int,
     *     active: int,
     *     totalQuantity: int,
     *     potentialRevenue: float
     * }
     */
    private function getStatistics(): array
    {
        $today = today();

        $activeDrops = Drop::query()
            ->whereNotNull('sale_started_at')
            ->whereDate('sale_started_at', '<=', $today)
            ->where(function (Builder $query) use ($today): void {
                $query
                    ->whereNull('sale_ended_at')
                    ->orWhereDate('sale_ended_at', '>=', $today);
            });

        return [
            'total' => Drop::query()->count(),
            'active' => $activeDrops->count(),
            'totalQuantity' => (int) Drop::query()->sum('edition_size'),
            'potentialRevenue' => (float) Drop::query()
                ->selectRaw('COALESCE(SUM(edition_size * price), 0) as aggregate')
                ->value('aggregate'),
        ];
    }
}