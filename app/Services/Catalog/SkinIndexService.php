<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\{Drop, Skin};
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Подготавливает данные для страницы управления скинами.
 *
 * Отвечает за поиск, фильтрацию и пагинацию скинов,
 * загрузку связанных дропов и формирование статистики каталога.
 */
class SkinIndexService
{
    /**
     * Получает данные для страницы списка скинов.
     *
     * @param array{
     *     search?: string|null,
     *     status?: string|null
     * } $filters Параметры поиска и фильтрации.
     *
     * @return array{
     *     skins: LengthAwarePaginator,
     *     drops: \Illuminate\Database\Eloquent\Collection,
     *     stats: array{
     *         total: int,
     *         active: int,
     *         inactive: int,
     *         deleted: int
     *     },
     *     filters: array{
     *         search: string,
     *         status: string
     *     }
     * }
     */
    public function getIndexData(array $filters = []): array
    {
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? 'all';

        if (!in_array($status, ['all', 'active', 'inactive', 'deleted'], true)) {
            $status = 'all';
        }

        $skins = Skin::query()
            ->withTrashed()
            ->with('drops')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', function ($query): void {
                $query
                    ->whereNull('deleted_at')
                    ->where('is_active', true);
            })
            ->when($status === 'inactive', function ($query): void {
                $query
                    ->whereNull('deleted_at')
                    ->where('is_active', false);
            })
            ->when($status === 'deleted', function ($query): void {
                $query->whereNotNull('deleted_at');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $drops = Drop::with('skin')
            ->latest()
            ->get();

        $stats = [
            'total' => Skin::query()->count(),
            'active' => Skin::query()
                ->where('is_active', true)
                ->count(),
            'inactive' => Skin::query()
                ->where('is_active', false)
                ->count(),
            'deleted' => Skin::onlyTrashed()->count(),
        ];

        return [
            'skins' => $skins,
            'drops' => $drops,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ];
    }
}