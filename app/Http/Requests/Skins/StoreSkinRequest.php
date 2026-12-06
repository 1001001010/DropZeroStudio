<?php

declare(strict_types=1);

namespace App\Http\Requests\Skins;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSkinRequest extends FormRequest
{
    /**
     * Определяет, разрешено ли выполнение запроса.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки данных для создания скина.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Название и уникальный идентификатор скина.
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('skins', 'slug'),
            ],

            // Описание скина.
            'description' => [
                'nullable',
                'string',
            ],

            // Файл 3D-модели.
            'model_path' => [
                'required',
                'file',
                'extensions:glb,gltf,fbx,obj',
                'max:204800',
            ],

            // Цветовая палитра.
            'primary_color' => [
                'required',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],

            'secondary_color' => [
                'required',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],

            'accent_color' => [
                'required',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],

            // Изображение для предварительного просмотра.
            'preview_image' => [
                'required',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:10240',
            ],

            // Статус активности скина.
            'is_active' => [
                'required',
                'boolean',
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
            // Название.
            'name.required' => 'Введите название скина.',
            'name.string' => 'Название скина должно быть строкой.',
            'name.max' => 'Название скина не должно превышать 255 символов.',

            // Slug.
            'slug.required' => 'Укажите slug скина.',
            'slug.string' => 'Slug должен быть строкой.',
            'slug.max' => 'Slug не должен превышать 255 символов.',
            'slug.alpha_dash' => 'Slug может содержать только буквы, цифры, дефисы и подчёркивания.',
            'slug.unique' => 'Скин с таким slug уже существует.',

            // Описание.
            'description.string' => 'Описание скина должно быть строкой.',

            // 3D-модель.
            'model_path.required' => 'Загрузите 3D-модель.',
            'model_path.file' => 'Загруженная 3D-модель должна быть файлом.',
            'model_path.extensions' => 'Допустимые форматы 3D-модели: GLB, GLTF, FBX и OBJ.',
            'model_path.max' => 'Размер 3D-модели не должен превышать 200 МБ.',

            // Цветовая палитра.
            'primary_color.required' => 'Укажите основной цвет.',
            'primary_color.string' => 'Основной цвет должен быть строкой.',
            'primary_color.regex' => 'Основной цвет должен быть в формате HEX, например #AA141E.',

            'secondary_color.required' => 'Укажите вторичный цвет.',
            'secondary_color.string' => 'Вторичный цвет должен быть строкой.',
            'secondary_color.regex' => 'Вторичный цвет должен быть в формате HEX, например #AA141E.',

            'accent_color.required' => 'Укажите акцентный цвет.',
            'accent_color.string' => 'Акцентный цвет должен быть строкой.',
            'accent_color.regex' => 'Акцентный цвет должен быть в формате HEX, например #AA141E.',

            // Изображение превью.
            'preview_image.required' => 'Загрузите изображение превью.',
            'preview_image.image' => 'Превью должно быть изображением.',
            'preview_image.mimes' => 'Допустимые форматы превью: JPEG, JPG, PNG и WEBP.',
            'preview_image.max' => 'Размер изображения превью не должен превышать 10 МБ.',

            // Статус активности.
            'is_active.required' => 'Укажите статус активности скина.',
            'is_active.boolean' => 'Статус активности скина имеет некорректное значение.',
        ];
    }
}