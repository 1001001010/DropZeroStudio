<?php

declare(strict_types=1);

namespace App\Http\Requests\Drops;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDropRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли выполнение запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки данных для создания дропа.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Скин, к которому относится дроп.
            'skin_id' => [
                'required',
                'integer',
                Rule::exists('skins', 'id'),
            ],

            // Основная информация о дропе.
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            // Размер тиража.
            'edition_size' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],

            // Стоимость одной фигурки.
            'price' => [
                'required',
                'numeric',
                'min:0',
            ],

            // Период производства.
            'production_started_at' => [
                'required',
                'date_format:Y-m-d',
            ],

            'production_completed_at' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:production_started_at',
            ],

            // Период продаж.
            'sale_started_at' => [
                'required',
                'date_format:Y-m-d',
            ],

            'sale_ended_at' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:sale_started_at',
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
            // Скин.
            'skin_id.required' => 'Выберите скин.',
            'skin_id.integer' => 'Некорректный идентификатор скина.',
            'skin_id.exists' => 'Выбранный скин не существует.',

            // Название дропа.
            'name.required' => 'Введите название дропа.',
            'name.string' => 'Название дропа должно быть строкой.',
            'name.max' => 'Название дропа не должно превышать 255 символов.',

            // Размер тиража.
            'edition_size.required' => 'Укажите размер тиража.',
            'edition_size.integer' => 'Размер тиража должен быть целым числом.',
            'edition_size.min' => 'Тираж должен содержать не менее 1 фигурки.',
            'edition_size.max' => 'Тираж не может превышать 10 000 фигурок.',

            // Цена.
            'price.required' => 'Укажите цену.',
            'price.numeric' => 'Цена должна быть числом.',
            'price.min' => 'Цена не может быть отрицательной.',

            // Производство.
            'production_started_at.required' => 'Укажите дату начала производства.',
            'production_started_at.date_format' => 'Дата начала производства должна иметь формат ГГГГ-ММ-ДД.',

            'production_completed_at.required' => 'Укажите дату окончания производства.',
            'production_completed_at.date_format' => 'Дата окончания производства должна иметь формат ГГГГ-ММ-ДД.',
            'production_completed_at.after_or_equal' => 'Дата окончания производства не может быть раньше даты его начала.',

            // Продажи.
            'sale_started_at.required' => 'Укажите дату начала продаж.',
            'sale_started_at.date_format' => 'Дата начала продаж должна иметь формат ГГГГ-ММ-ДД.',

            'sale_ended_at.required' => 'Укажите дату окончания продаж.',
            'sale_ended_at.date_format' => 'Дата окончания продаж должна иметь формат ГГГГ-ММ-ДД.',
            'sale_ended_at.after_or_equal' => 'Дата окончания продаж не может быть раньше даты их начала.',
        ];
    }
}