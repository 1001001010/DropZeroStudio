<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminMiddleware
{
    /**
     * Проверяет права администратора и передаёт запрос дальше.
     *
     * @param Request $request Входящий HTTP-запрос.
     * @param Closure $next Следующий обработчик middleware.
     *
     * @return Response HTTP-ответ следующего обработчика.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException Если пользователь не является администратором.
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 403);

        return $next($request);
    }
}