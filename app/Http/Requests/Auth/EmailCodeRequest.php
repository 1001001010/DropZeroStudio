<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class EmailCodeRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли выполнение запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила валидации email, кода подтверждения и согласий.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // Данные для подтверждения email.
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'digits:6'],

            // Обязательные согласия при регистрации.
            'personal_data_consent' => ['required', 'accepted'],
            'terms_accepted' => ['required', 'accepted'],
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
            // Email.
            'email.required' => 'Email не указан.',
            'email.email' => 'Введите корректный email.',

            // Код подтверждения.
            'code.required' => 'Введите код подтверждения.',
            'code.digits' => 'Код должен состоять из 6 цифр.',

            // Согласие на обработку персональных данных.
            'personal_data_consent.required' => 'Необходимо дать согласие на обработку персональных данных.',
            'personal_data_consent.accepted' => 'Необходимо дать согласие на обработку персональных данных.',

            // Принятие пользовательского соглашения.
            'terms_accepted.required' => 'Необходимо принять пользовательское соглашение.',
            'terms_accepted.accepted' => 'Необходимо принять пользовательское соглашение.',
        ];
    }
}