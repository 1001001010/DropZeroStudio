<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\{Model, SoftDeletes};
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Модель скина коллекционной фигурки.
 *
 * Хранит характеристики, цвета и пути к файлам 3D-модели и изображения.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $model_path
 * @property string|null $primary_color
 * @property string|null $secondary_color
 * @property string|null $accent_color
 * @property string|null $preview_image
 * @property bool $is_active
 */
class Skin extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * Файлы и основные характеристики скина сохраняются
     * через SkinService после проверки входных данных.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'model_path',
        'primary_color',
        'secondary_color',
        'accent_color',
        'preview_image',
        'is_active',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * is_active всегда возвращается как boolean,
     * независимо от того, как значение хранится в БД.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Возвращает дропы, связанные с этим скином.
     *
     * Один скин может использоваться в нескольких дропах.
     */
    public function drops(): HasMany
    {
        return $this->hasMany(Drop::class);
    }
}