<?php

declare(strict_types=1);

namespace App\Http\Requests\Cdek;

use Illuminate\Foundation\Http\FormRequest;

class CalculateCdekTariffsRequest extends FormRequest
{
    /**
     * Определяет, может ли пользователь выполнить запрос.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила валидации расчёта тарифов СДЭК.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'from_location' => [
                'required',
                'array:code,address',
            ],
            'from_location.code' => [
                'required',
                'integer',
                'min:1',
            ],
            'from_location.address' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'to_location' => [
                'required',
                'array:code,address',
            ],
            'to_location.code' => [
                'required',
                'integer',
                'min:1',
            ],
            'to_location.address' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'shipment_point' => [
                'sometimes',
                'string',
                'min:1',
            ],
            'delivery_point' => [
                'sometimes',
                'string',
                'min:1',
            ],

            'packages' => [
                'required',
                'array',
                'min:1',
            ],
            'packages.*' => [
                'required',
                'array:weight,length,width,height,comment',
            ],
            'packages.*.weight' => [
                'required',
                'integer',
                'min:1',
            ],
            'packages.*.length' => [
                'required',
                'integer',
                'min:1',
            ],
            'packages.*.width' => [
                'required',
                'integer',
                'min:1',
            ],
            'packages.*.height' => [
                'required',
                'integer',
                'min:1',
            ],
            'packages.*.comment' => [
                'sometimes',
                'nullable',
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
            'from_location.required' => 'Укажите город отправления.',
            'from_location.array' => 'Некорректные данные города отправления.',
            'from_location.code.required' => 'Укажите код города отправления.',
            'from_location.code.integer' => 'Код города отправления должен быть числом.',
            'from_location.code.min' => 'Некорректный код города отправления.',
            'from_location.address.string' => 'Адрес отправления должен быть строкой.',

            'to_location.required' => 'Укажите город получения.',
            'to_location.array' => 'Некорректные данные города получения.',
            'to_location.code.required' => 'Укажите код города получения.',
            'to_location.code.integer' => 'Код города получения должен быть числом.',
            'to_location.code.min' => 'Некорректный код города получения.',
            'to_location.address.string' => 'Адрес получения должен быть строкой.',

            'shipment_point.string' => 'Некорректный пункт отправления СДЭК.',
            'shipment_point.min' => 'Укажите корректный пункт отправления СДЭК.',
            'delivery_point.string' => 'Некорректный пункт получения СДЭК.',
            'delivery_point.min' => 'Укажите корректный пункт получения СДЭК.',

            'packages.required' => 'Укажите параметры посылки.',
            'packages.array' => 'Некорректный формат данных посылки.',
            'packages.min' => 'Необходимо указать хотя бы одну посылку.',
            'packages.*.array' => 'Некорректные параметры упаковки.',
            'packages.*.weight.required' => 'Укажите вес посылки.',
            'packages.*.weight.integer' => 'Вес посылки должен быть целым числом.',
            'packages.*.weight.min' => 'Вес посылки должен быть больше нуля.',
            'packages.*.length.required' => 'Укажите длину посылки.',
            'packages.*.length.integer' => 'Длина посылки должна быть целым числом.',
            'packages.*.length.min' => 'Длина посылки должна быть больше нуля.',
            'packages.*.width.required' => 'Укажите ширину посылки.',
            'packages.*.width.integer' => 'Ширина посылки должна быть целым числом.',
            'packages.*.width.min' => 'Ширина посылки должна быть больше нуля.',
            'packages.*.height.required' => 'Укажите высоту посылки.',
            'packages.*.height.integer' => 'Высота посылки должна быть целым числом.',
            'packages.*.height.min' => 'Высота посылки должна быть больше нуля.',
            'packages.*.comment.string' => 'Комментарий к посылке должен быть строкой.',
        ];
    }

    /**
     * Возвращает человекочитаемые названия полей.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from_location' => 'город отправления',
            'from_location.code' => 'код города отправления',
            'from_location.address' => 'адрес отправления',
            'to_location' => 'город получения',
            'to_location.code' => 'код города получения',
            'to_location.address' => 'адрес получения',
            'shipment_point' => 'пункт отправления СДЭК',
            'delivery_point' => 'пункт получения СДЭК',
            'packages' => 'посылки',
            'packages.*.weight' => 'вес посылки',
            'packages.*.length' => 'длина посылки',
            'packages.*.width' => 'ширина посылки',
            'packages.*.height' => 'высота посылки',
            'packages.*.comment' => 'комментарий к посылке',
        ];
    }
}