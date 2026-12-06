<?php

declare(strict_types=1);

namespace App\Http\Requests\Cdek;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCdekShipmentRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли пользователю создавать отправление.
     *
     * Доступ к маршруту ограничен middleware auth и admin.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки данных отправления.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'tariff_code' => ['required', 'integer', 'min:1'],
            'tariff_name' => ['required', 'string', 'max:255'],
            'delivery_cost' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'delivery_mode' => ['required', 'in:pvz,address'],

            // Отправитель.
            'sender' => ['required', 'array'],
            'sender.name' => ['required', 'string', 'max:255'],
            'sender.company' => ['required', 'string', 'max:255'],
            'sender.phone' => ['required', 'string', 'max:30'],
            'sender.email' => ['nullable', 'email', 'max:255'],
            'sender.city' => ['required', 'string', 'max:150'],
            'sender.city_code' => ['nullable', 'integer', 'min:1'],
            'sender.cityCode' => ['nullable', 'integer', 'min:1'],
            'sender.address' => ['nullable', 'string', 'max:1000'],
            'sender.shipment_point' => ['nullable', 'string', 'max:64'],
            'sender.from_location' => ['nullable', 'array'],
            'sender.from_location.code' => ['nullable', 'integer', 'min:1'],
            'sender.from_location.address' => ['nullable', 'string', 'max:1000'],

            // Получатель.
            'recipient' => ['required', 'array'],
            'recipient.name' => ['required', 'string', 'max:255'],
            'recipient.phone' => ['required', 'string', 'max:30'],
            'recipient.email' => ['nullable', 'email', 'max:255'],
            'recipient.country' => ['nullable', 'string', 'max:100'],
            'recipient.city' => ['required', 'string', 'max:150'],
            'recipient.postal_code' => ['nullable', 'string', 'max:32'],
            'recipient.city_code' => ['nullable', 'integer', 'min:1'],
            'recipient.cityCode' => ['nullable', 'integer', 'min:1'],
            'recipient.address' => ['nullable', 'string', 'max:1000'],
            'recipient.delivery_point' => ['nullable', 'string', 'max:64'],
            'recipient.to_location' => ['nullable', 'array'],
            'recipient.to_location.code' => ['nullable', 'integer', 'min:1'],
            'recipient.to_location.address' => ['nullable', 'string', 'max:1000'],

            // Грузовые места.
            'packages' => ['required', 'array', 'min:1'],
            'packages.*' => ['required', 'array'],
            'packages.*.number' => ['required', 'string', 'max:36'],
            'packages.*.weight' => ['required', 'integer', 'min:1'],
            'packages.*.length' => ['required', 'integer', 'min:1'],
            'packages.*.width' => ['required', 'integer', 'min:1'],
            'packages.*.height' => ['required', 'integer', 'min:1'],
            'packages.*.comment' => ['required', 'string', 'max:255'],

            'comment' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Выполняет дополнительные проверки взаимосвязанных полей.
     *
     * Проверяет, что для каждого направления указан подходящий
     * вариант доставки: ПВЗ либо полный адрес с кодом города.
     *
     * @return array<int, callable>
     */
    protected function after(): array
    {
        return [
            function (Validator $validator): void {
                $mode = $this->input('delivery_mode');

                if (!in_array($mode, ['pvz', 'address'], true)) {
                    return;
                }

                if ($mode === 'pvz') {
                    $this->validatePickupPoint(
                        validator: $validator,
                        field: 'sender.shipment_point',
                        value: $this->input('sender.shipment_point'),
                        label: 'пункт отправления',
                    );

                    $this->validatePickupPoint(
                        validator: $validator,
                        field: 'recipient.delivery_point',
                        value: $this->input('recipient.delivery_point'),
                        label: 'пункт получения',
                    );

                    return;
                }

                $this->validateAddressDestination(
                    validator: $validator,
                    prefix: 'sender',
                    locationField: 'from_location',
                    cityLabel: 'отправления',
                );

                $this->validateAddressDestination(
                    validator: $validator,
                    prefix: 'recipient',
                    locationField: 'to_location',
                    cityLabel: 'получения',
                );
            },
        ];
    }

    /**
     * Проверяет наличие кода пункта выдачи.
     */
    private function validatePickupPoint(
        Validator $validator,
        string $field,
        mixed $value,
        string $label,
    ): void {
        if (!is_string($value) || trim($value) === '') {
            $validator->errors()->add(
                $field,
                "Необходимо указать код {$label} СДЭК.",
            );
        }
    }

    /**
     * Проверяет код города и адрес для адресной доставки.
     *
     * Сохраняет приоритет вложенного from_location / to_location,
     * который используется в контроллере.
     */
    private function validateAddressDestination(
        Validator $validator,
        string $prefix,
        string $locationField,
        string $cityLabel,
    ): void {
        $location = $this->input("{$prefix}.{$locationField}");

        if ($location !== null) {
            $code = is_array($location)
                ? ($location['code'] ?? null)
                : null;

            $address = is_array($location)
                ? ($location['address'] ?? null)
                : null;
        } else {
            $code = $this->input("{$prefix}.city_code")
                ?? $this->input("{$prefix}.cityCode");

            $address = $this->input("{$prefix}.address");
        }

        if (!$this->isPositiveInteger($code)) {
            $validator->errors()->add(
                "{$prefix}.{$locationField}.code",
                "Необходимо указать корректный код города {$cityLabel} СДЭК.",
            );
        }

        if (!is_string($address) || trim($address) === '') {
            $validator->errors()->add(
                "{$prefix}.{$locationField}.address",
                "Необходимо указать полный адрес {$cityLabel}.",
            );
        }
    }

    /**
     * Проверяет положительное целое число.
     */
    private function isPositiveInteger(mixed $value): bool
    {
        if (!is_int($value) && !is_string($value)) {
            return false;
        }

        $validated = filter_var(
            $value,
            FILTER_VALIDATE_INT,
        );

        return $validated !== false && $validated > 0;
    }

    /**
     * Возвращает пользовательские сообщения об ошибках.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Поле обязательно для заполнения.',
            'array' => 'Поле должно содержать корректный набор данных.',
            'integer' => 'Поле должно содержать целое число.',
            'numeric' => 'Поле должно содержать число.',
            'min' => 'Значение поля слишком мало.',
            'max' => 'Значение поля превышает допустимый размер.',
            'string' => 'Поле должно содержать текст.',
            'email' => 'Укажите корректный адрес электронной почты.',
            'size' => 'Поле должно содержать :size символа.',
            'in' => 'Выбран недопустимый способ доставки.',
            'packages.min' => 'Необходимо добавить хотя бы одну упаковку.',
            'packages.*.number.required' => 'Необходимо указать номер упаковки.',
            'packages.*.comment.required' => 'Необходимо указать комментарий упаковки.',
        ];
    }

    /**
     * Возвращает названия полей для сообщений валидации.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tariff_code' => 'код тарифа',
            'tariff_name' => 'название тарифа',
            'delivery_cost' => 'стоимость доставки',
            'currency' => 'валюта',
            'delivery_mode' => 'способ доставки',

            'sender.name' => 'имя отправителя',
            'sender.company' => 'компания отправителя',
            'sender.phone' => 'телефон отправителя',
            'sender.email' => 'почта отправителя',
            'sender.city' => 'город отправителя',

            'recipient.name' => 'имя получателя',
            'recipient.phone' => 'телефон получателя',
            'recipient.email' => 'почта получателя',
            'recipient.city' => 'город получателя',

            'packages' => 'упаковки',
            'packages.*.number' => 'номер упаковки',
            'packages.*.weight' => 'вес упаковки',
            'packages.*.length' => 'длина упаковки',
            'packages.*.width' => 'ширина упаковки',
            'packages.*.height' => 'высота упаковки',
            'packages.*.comment' => 'комментарий упаковки',
            'comment' => 'комментарий к отправлению',
        ];
    }
}