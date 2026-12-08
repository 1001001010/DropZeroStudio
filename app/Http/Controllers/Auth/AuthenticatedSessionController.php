<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\{
    EmailCodeRequest,
    SecretVerifyRequest,
    VerifyToyCodeRequest,
    ToyLoginCodeRequest,
};
use App\Services\Auth\LoginService;
use Illuminate\Http\{
    JsonResponse,
    RedirectResponse,
    Request
};
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        protected LoginService $toyRegistrationService
    ) {
    }

    /**
     * Отображение страницы авторизации.
     *
     * @return \Inertia\Response|RedirectResponse
     */
    public function login()
    {
        if (!Auth::check()) {
            return Inertia::render('auth/login');
        }

        $toyCode = session('toy_code');

        if (!$toyCode) {
            return Inertia::render('auth/login');
        }

        return redirect()->route('toy.profile', [
            'code' => $toyCode,
        ]);
    }

    /**
     * Выход пользователя из аккаунта.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Вы успешно вышли из аккаунта.');
    }

    /**
     * Проверка кода игрушки и определение способа авторизации.
     *
     * @param VerifyToyCodeRequest $request
     * @return JsonResponse
     */
    public function code(VerifyToyCodeRequest $request): JsonResponse
    {
        $result = $this->toyRegistrationService->checkToyCode(
            $request->validated('toy_code')
        );

        return response()->json(
            $result,
            $result['status'] ?? 200
        );
    }

    /**
     * Проверка секретного ключа и отправка кода подтверждения.
     *
     * @param SecretVerifyRequest $request
     * @return JsonResponse
     */
    public function verify(SecretVerifyRequest $request): JsonResponse
    {
        $result = $this->toyRegistrationService->verify(
            $request->validated('toy_code'),
            $request->validated('email'),
            $request->validated('secret_key')
        );

        return response()->json(
            $result,
            $result['status'] ?? 200
        );
    }

    /**
     * Подтверждение кода активации игрушки.
     *
     * @param EmailCodeRequest $request
     * @return JsonResponse
     */

    public function confirm(EmailCodeRequest $request): JsonResponse
    {
        $data = $request->validated();

        $result = $this->toyRegistrationService->confirm(
            $data['email'],
            $data['code'],
            $data['personal_data_consent'],
            $data['terms_accepted'],
            $request->ip(),
            $request->userAgent()
        );

        if ($result['success']) {
            $request->session()->regenerate();

            $request->session()->put(
                'toy_code',
                $result['toy']['code']
            );
        }

        return response()->json(
            $result,
            $result['status'] ?? 200
        );
    }

    public function resendCode(Request $request): JsonResponse
    {
        $result = $this->toyRegistrationService->resendCode(
            $request->validate([
                'toy_code' => ['required', 'string'],
                'email' => ['nullable', 'email'],
            ])
        );

        return response()->json(
            $result,
            $result['status'] ?? 200
        );
    }

    /**
     * Отправка кода для входа по активированной игрушке.
     *
     * @param ToyLoginCodeRequest $request
     * @return JsonResponse
     */
    public function toyLoginCode(
        ToyLoginCodeRequest $request
    ): JsonResponse {
        $result = $this->toyRegistrationService->sendToyLoginCode(
            $request->validated('toy_code')
        );

        return response()->json(
            $result,
            $result['status'] ?? 200
        );
    }

    /**
     * Подтверждение кода входа по игрушке.
     *
     * @param ToyLoginCodeRequest $request
     * @return JsonResponse
     */
    public function confirmToyLogin(
        ToyLoginCodeRequest $request
    ): JsonResponse {
        $result = $this->toyRegistrationService->confirmToyLogin(
            $request->validated('toy_code'),
            $request->validated('code')
        );

        if ($result['success']) {
            $request->session()->regenerate();

            $request->session()->put(
                'toy_code',
                $result['toy']['code']
            );
        }

        return response()->json(
            $result,
            $result['status'] ?? 200
        );
    }
}
