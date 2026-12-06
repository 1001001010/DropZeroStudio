<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

/**
 * Модель юридического документа.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $route
 * @property int|null $current_version_id
 * @property bool $is_active
 */
class LegalDocument extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'slug',
        'route',
        'current_version_id',
        'is_active',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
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
     * Возвращает все редакции юридического документа.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(LegalDocumentVersion::class, 'document_id');
    }

    /**
     * Возвращает текущую опубликованную редакцию документа.
     */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(
            LegalDocumentVersion::class,
            'current_version_id',
        );
    }
}
