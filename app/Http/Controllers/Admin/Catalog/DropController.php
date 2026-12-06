<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drops\{StoreDropRequest, UpdateDropRequest};
use App\Models\Drop;
use App\Services\Catalog\{DropCreationService, DropIndexService};
use Illuminate\Http\{RedirectResponse, Request};
use Inertia\{Inertia, Response};

class DropController extends Controller
{

    /**
     * Отображает список дропов и сводную статистику каталога.
     *
     * Получает параметры поиска и фильтрации из запроса,
     * передаёт их сервису подготовки данных.
     *
     * @param Request $request HTTP-запрос с параметрами фильтрации.
     * @param DropIndexService $dropIndexService Сервис подготовки данных страницы.
     *
     * @return Response Inertia-ответ со списком дропов, скинами и статистикой.
     */
    public function index(
        Request $request,
        DropIndexService $dropIndexService,
    ): Response {
        $this->authorize('viewAny', Drop::class);

        return Inertia::render(
            'admin/drops/index',
            $dropIndexService->getIndexData(
                search: $request->query('search'),
                status: $request->query('status', 'all'),
            ),
        );
    }


    /**
     * Создаёт дроп и связанные с ним игрушки.
     *
     * @param StoreDropRequest $request Запрос с проверенными данными дропа.
     * @param DropCreationService $service Сервис создания дропа.
     *
     * @return RedirectResponse Перенаправление с результатом операции.
     */
    public function store(
        StoreDropRequest $request,
        DropCreationService $service,
    ): RedirectResponse {
        $drop = $service->create($request->validated());

        return back()->with('msg', [
            'title' => 'Дроп успешно создан.'
        ]);
    }


    /**
     * Обновляет данные существующего дропа.
     *
     * @param UpdateDropRequest $request Запрос с валидированными данными.
     * @param Drop $drop Обновляемый дроп.
     *
     * @return RedirectResponse Перенаправление с сообщением об успехе.
     */
    public function update(
        UpdateDropRequest $request,
        Drop $drop,
    ): RedirectResponse {
        $drop->update($request->validated());

        return back()->with('msg', [
            'title' => 'Дроп успешно обновлён.'
        ]);
    }
}
