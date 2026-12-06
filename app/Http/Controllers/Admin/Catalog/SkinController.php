<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Skins\{StoreSkinRequest, UpdateSkinRequest};
use App\Models\Skin;
use App\Services\Catalog\{SkinIndexService, SkinService};
use Illuminate\Http\{Request, RedirectResponse};
use Inertia\{Inertia, Response};

class SkinController extends Controller
{
    /**
     * Отображает страницу управления скинами.
     *
     * @return Response Inertia-ответ со списком скинов, дропов и статистикой.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права просматривать скины.
     */
    public function index(
        Request $request,
        SkinIndexService $skinIndexService,
    ): Response {
        $this->authorize('viewAny', Skin::class);

        return Inertia::render(
            'admin/skins/index',
            $skinIndexService->getIndexData(
                $request->only(['search', 'status']),
            ),
        );
    }

    /**
     * Создаёт новый скин.
     *
     * @param StoreSkinRequest $request Запрос с валидированными данными скина.
     * @param SkinService $skinService Сервис управления скинами.
     *
     * @return RedirectResponse Перенаправление на страницу списка скинов.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права создавать скины.
     * @throws \Throwable Если при создании скина произошла ошибка.
     */
    public function store(
        StoreSkinRequest $request,
        SkinService $skinService,
    ): RedirectResponse {
        $this->authorize('create', Skin::class);

        $skinService->create($request->validated());

        return to_route('admin.skins.index')->with('msg', [
            'title' => 'Скин успешно создан.'
        ]);
    }

    /**
     * Обновляет существующий скин.
     *
     *
     * @param UpdateSkinRequest $request Запрос с валидированными данными.
     * @param Skin $skin Скин, полученный через Route Model Binding.
     * @param SkinService $skinService Сервис управления скинами.
     *
     * @return RedirectResponse Перенаправление с сообщением о результате операции.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права изменять скин.
     * @throws \Throwable Если при обновлении скина произошла ошибка.
     */
    public function update(
        UpdateSkinRequest $request,
        Skin $skin,
        SkinService $skinService,
    ): RedirectResponse {
        $this->authorize('update', $skin);

        $skinService->update(
            $skin,
            $request->validated(),
        );

        return back()->with('msg', [
            'title' => 'Скин успешно обновлён.'
        ]);
    }

    /**
     * Перемещает скин в корзину посредством мягкого удаления.
     *
     * @param Skin $skin Скин, полученный через Route Model Binding.
     *
     * @return RedirectResponse Перенаправление с результатом операции.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права удалять скин.
     */
    public function destroy(Skin $skin): RedirectResponse
    {
        $this->authorize('delete', $skin);

        if ($skin->trashed()) {
            return back()->with(
                'error',
                'Этот скин уже находится в корзине.',
            );
        }

        $skin->delete();

        return back()->with('msg', [
            'title' => 'Скин успешно удален.'
        ]);
    }

    /**
     * Восстанавливает скин из корзины.

     * @param Skin $skin Скин, включая мягко удалённые записи.
     *
     * @return RedirectResponse Перенаправление с результатом операции.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права восстанавливать скин.
     */
    public function restore(Skin $skin): RedirectResponse
    {
        $this->authorize('restore', $skin);

        if (!$skin->trashed()) {
            return back()->with('msg', [
                'title' => 'Скин не находится в корзине.',
            ]);
        }

        $skin->restore();

        return back()->with('msg', [
            'title' => 'Скин успешно восстановлен.'
        ]);
    }
}
