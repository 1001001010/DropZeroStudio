<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Toys\ToyProfileService;
use Illuminate\Http\Request;
use Inertia\{Inertia, Response};
use Symfony\Component\HttpKernel\Exception\HttpException;

class ToyProfileController extends Controller
{
    /**
     * Отображает личную коллекцию фигурок пользователя.
     *
     * @param Request $request HTTP-запрос с данными авторизованного пользователя.
     * @param string $code Уникальный код фигурки, выбранной для отображения.
     * @param ToyProfileService $toyProfileService Сервис получения данных коллекции.
     *
     * @return Response Inertia-ответ со страницей профиля и данными коллекции.
     *
     * @throws HttpException Если пользователь не авторизован или фигурка не найдена.
     */
    public function profile(
        Request $request,
        string $code,
        ToyProfileService $toyProfileService,
    ): Response {
        $user = $request->user();

        abort_unless($user, 401);

        $profileData = $toyProfileService->getProfileData(
            $user->getAuthIdentifier(),
            $code,
        );

        abort_if(
            $profileData === null,
            404,
            'Игрушка не найдена или она вам не принадлежит',
        );

        return Inertia::render('profile', $profileData);
    }
}
