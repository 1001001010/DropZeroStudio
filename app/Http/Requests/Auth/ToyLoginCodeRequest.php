<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ToyLoginCodeRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли выполнение запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки кода фигурки и кода подтверждения.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // Код фигурки.
            'toy_code' => [
                'required',
                'string',
            ],

            // Шестизначный код подтверждения.
            'code' => [
                'required',
                'string',
                'digits:6',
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
            // Код подтверждения.
            'code.required' => 'Введите код подтверждения.',
            'code.digits' => 'Код подтверждения должен состоять из 6 цифр.',
        ];
    }
}