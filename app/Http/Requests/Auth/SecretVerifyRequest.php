<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SecretVerifyRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли выполнение запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки кода фигурки, email и секретного ключа.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // Код фигурки в формате XX-000.
            'toy_code' => [
                'required',
                'string',
                'regex:/^[A-Z]{2}-\d{3}$/',
                'exists:toys,code',
            ],

            // Электронная почта владельца.
            'email' => [
                'required',
                'email',
            ],

            // Секретный ключ фигурки.
            'secret_key' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Возвращает пользовательские сообщения об ошибках валидации.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // Код фигурки.
            'toy_code.required' => 'Введите код фигурки.',
            'toy_code.regex' => 'Код фигурки должен иметь формат XX-000.',
            'toy_code.exists' => 'Фигурка с таким кодом не найдена.',

            // Электронная почта.
            'email.required' => 'Введите адрес электронной почты.',
            'email.email' => 'Введите корректный адрес электронной почты.',

            // Секретный ключ.
            'secret_key.required' => 'Введите секретный ключ.',
        ];
    }
}
