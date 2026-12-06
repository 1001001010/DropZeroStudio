<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyToyCodeRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли выполнение запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки кода фигурки.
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
            'toy_code.required' => 'Введите код фигурки.',
            'toy_code.regex' => 'Код фигурки должен иметь формат XX-000.',
            'toy_code.exists' => 'Фигурка с таким кодом не найдена.',
        ];
    }
}
