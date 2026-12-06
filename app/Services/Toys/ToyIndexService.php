<?php

declare(strict_types=1);

namespace App\Services\Toys;

use App\Models\Drop;
use App\Models\Toy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ToyIndexService
{
    /**
     * Подготавливает данные для страницы управления коллекционными игрушками.
     *
     * @param array{
     *     search?: string|null,
     *     status?: string|null,
     *     drop_id?: int|null
     * } $filters Параметры фильтрации списка игрушек.
     *
     * @return array{
     *     toys: LengthAwarePaginator,
     *     stats: array{
     *         total: int,
     *         produced: int,
     *         available: int,
     *         sold: int,
     *         deleted: int
     *     },
     *     drops: Collection<int, Drop>,
     *     filters: array{
     *         search: string,
     *         status: string,
     *         drop_id: int|string
     *     }
     * }
     */
    public function getIndexData(array $filters): array
    {
        $status = $filters['status'] ?? 'all';

        $query = $status === 'deleted'
            ? Toy::onlyTrashed()
            : Toy::query();

        $query->with([
            'drop:id,skin_id,name',
            'drop.skin:id,name,preview_image',
            'user:id,email',
        ]);

        $query
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('code', 'like', "%{$search}%");

                        if (ctype_digit($search)) {
                            $query->orWhere('id', (int) $search);
                        }
                    });
                }
            )
            ->when(
                !empty($filters['drop_id']),
                fn(Builder $query) => $query->where(
                    'drop_id',
                    $filters['drop_id']
                )
            )
            ->when(
                $status !== 'all' && $status !== 'deleted',
                fn(Builder $query) => $query->where('status', $status)
            );

        $toys = $query
            ->orderBy('drop_id')
            ->orderBy('number')
            ->paginate(20)
            ->withQueryString()
            ->through(fn(Toy $toy): array => [
                'id' => $toy->id,
                'dropId' => $toy->drop_id,
                'dropName' => $toy->drop?->name ?? 'Удалённый дроп',
                'skinName' => $toy->drop?->skin?->name,
                'userId' => $toy->user_id,
                'userName' => $toy->user?->email,
                'code' => $toy->code,
                'number' => $toy->number,
                'status' => $toy->status,
                'claimedAt' => $toy->claimed_at?->toDateTimeString(),
                'deletedAt' => $toy->deleted_at?->toDateTimeString(),
                'toyPhoto' => $toy->drop?->skin?->preview_image ?? '',
            ]);

        $stats = [
            'total' => Toy::query()->count(),
            'produced' => Toy::query()->where('status', 'produced')->count(),
            'available' => Toy::query()->where('status', 'available')->count(),
            'sold' => Toy::query()->where('status', 'sold')->count(),
            'deleted' => Toy::onlyTrashed()->count(),
        ];

        $drops = Drop::query()
            ->orderByDesc('created_at')
            ->get([
                'id',
                'name',
                'edition_size',
            ]);

        return [
            'toys' => $toys,
            'stats' => $stats,
            'drops' => $drops,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $status,
                'drop_id' => $filters['drop_id'] ?? 'all',
            ],
        ];
    }
}
