<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use App\Enums\{PaymentMethod, PaymentStatus};
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderPaymentRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли выполнение запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки данных при обновлении платежа.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Сумма платежа.
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],

            // Подтверждающий документ.
            'receipt' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],

            // Статус платежа.
            'status' => [
                'required',
                Rule::in(array_column(PaymentStatus::cases(), 'value')),
            ],

            // Способ оплаты.
            'method' => [
                'required',
                Rule::in(array_column(PaymentMethod::cases(), 'value')),
            ],

            // Информация о платёжной системе.
            'provider' => [
                'nullable',
                'string',
                'max:64',
            ],

            'transaction_id' => [
                'nullable',
                'string',
                'max:255',
            ],

            // Дата проведения платежа.
            'paid_at' => [
                'nullable',
                'date',
            ],

            // Дополнительные данные платежа.
            'metadata' => [
                'nullable',
                'array',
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
            // Сумма платежа.
            'amount.required' => 'Укажите сумму платежа.',
            'amount.numeric' => 'Сумма платежа должна быть числом.',
            'amount.gt' => 'Сумма платежа должна быть больше нуля.',
            'amount.decimal' => 'Сумма платежа может содержать не более двух знаков после запятой.',

            // Подтверждающий документ.
            'receipt.file' => 'Подтверждающий документ должен быть файлом.',
            'receipt.mimes' => 'Допустимые форматы документа: PDF, JPG, JPEG и PNG.',
            'receipt.max' => 'Размер документа не должен превышать 10 МБ.',

            // Статус платежа.
            'status.required' => 'Укажите статус платежа.',
            'status.in' => 'Выбран недопустимый статус платежа.',

            // Способ оплаты.
            'method.required' => 'Укажите способ оплаты.',
            'method.in' => 'Выбран недопустимый способ оплаты.',

            // Платёжная система.
            'provider.string' => 'Название платёжного провайдера должно быть строкой.',
            'provider.max' => 'Название платёжного провайдера не должно превышать 64 символа.',

            'transaction_id.string' => 'Идентификатор транзакции должен быть строкой.',
            'transaction_id.max' => 'Идентификатор транзакции не должен превышать 255 символов.',

            // Дата оплаты.
            'paid_at.date' => 'Укажите корректную дату оплаты.',

            // Дополнительные данные.
            'metadata.array' => 'Дополнительные данные должны иметь формат массива.',
        ];
    }

    /**
     * Возвращает понятные пользователю названия полей.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'amount' => 'сумма платежа',
            'receipt' => 'подтверждающий документ',
            'status' => 'статус платежа',
            'method' => 'способ оплаты',
            'provider' => 'платёжный провайдер',
            'transaction_id' => 'идентификатор транзакции',
            'paid_at' => 'дата оплаты',
            'metadata' => 'дополнительные данные',
        ];
    }

    /**
     * Преобразует metadata из JSON-строки в массив перед валидацией.
     *
     * Пустая строка преобразуется в null.
     * Некорректный JSON остаётся без изменений и не проходит валидацию.
     */
    protected function prepareForValidation(): void
    {
        $metadata = $this->input('metadata');

        if (!is_string($metadata)) {
            return;
        }

        if ($metadata === '') {
            $this->merge([
                'metadata' => null,
            ]);

            return;
        }

        $decoded = json_decode($metadata, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $this->merge([
                'metadata' => $decoded,
            ]);
        }
    }
}
