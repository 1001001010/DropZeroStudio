<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Toy;
use App\Services\Toys\ToyIndexService;
use Illuminate\Http\{RedirectResponse, Request};
use Inertia\{Inertia, Response};

class ToyController extends Controller
{
    /**
     * Отображает страницу управления игрушками.
     *
     * @param Request $request HTTP-запрос с параметрами фильтрации.
     * @param ToyIndexService $toyIndexService Сервис подготовки данных страницы.
     *
     * @return Response Inertia-ответ со списком игрушек и статистикой.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права просматривать игрушки.
     */
    public function index(
        Request $request,
        ToyIndexService $toyIndexService,
    ): Response {
        $this->authorize('viewAny', Toy::class);

        return Inertia::render(
            'admin/toys/index',
            $toyIndexService->getIndexData([
                'search' => $request->query('search'),
                'status' => $request->query('status', 'all'),
                'drop_id' => $request->filled('drop_id')
                    ? (int) $request->query('drop_id')
                    : null,
            ]),
        );
    }

    /**
     * Перемещает игрушку в корзину посредством мягкого удаления.
     *
     * @param Toy $toy Игрушка, полученная через Route Model Binding.
     *
     * @return RedirectResponse Перенаправление с результатом операции.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права удалять игрушку.
     */
    public function destroy(Toy $toy): RedirectResponse
    {
        $this->authorize('delete', $toy);

        $toy->delete();

        return back()->with('msg', [
            'title' => 'Игрушка успешно удалена.',
        ]);
    }

    /**
     * Восстанавливает игрушку из корзины.
     *
     * @param int $toy Идентификатор игрушки.
     *
     * @return RedirectResponse Перенаправление с результатом операции.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     *         Если пользователь не имеет права восстанавливать игрушку.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     *         Если удалённая игрушка не найдена.
     */
    public function restore(int $toy): RedirectResponse
    {
        $toy = Toy::onlyTrashed()->findOrFail($toy);

        $this->authorize('restore', $toy);

        $toy->restore();

        return back()->with('msg', [
            'title' => 'Игрушка успешно восстановлена.',
        ]);
    }
}
