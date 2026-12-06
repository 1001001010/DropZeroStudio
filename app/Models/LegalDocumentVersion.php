<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Carbon;

/**
 * Модель редакции юридического документа.
 *
 * @property int $id
 * @property int $document_id
 * @property int $version
 * @property string $content
 * @property string $content_hash
 * @property int|null $created_by
 * @property string $status
 * @property Carbon|null $published_at
 */
class LegalDocumentVersion extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'document_id',
        'version',
        'content',
        'content_hash',
        'created_by',
        'status',
        'published_at',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * Возвращает юридический документ, к которому относится редакция.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(LegalDocument::class, 'document_id');
    }

    /**
     * Возвращает пользователя, создавшего редакцию.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Возвращает согласия пользователей с этой редакцией документа.
     */
    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class, 'document_version_id');
    }
}
