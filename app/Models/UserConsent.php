<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Модель согласия пользователя на обработку данных или принятие документа.
 *
 * Хранит сведения о принятии конкретной редакции документа,
 * включая источник согласия и данные запроса.
 *
 * @property int $id
 * @property int $user_id
 * @property int $document_version_id
 * @property int|null $order_id
 * @property string|null $registration_uuid
 * @property string $source
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $accepted_at
 * @property Carbon|null $revoked_at
 */
class UserConsent extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'document_version_id',
        'order_id',
        'registration_uuid',
        'source',
        'ip_address',
        'user_agent',
        'accepted_at',
        'revoked_at',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * Возвращает пользователя, принявшего документ.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Возвращает конкретную редакцию принятого документа.
     */
    public function documentVersion(): BelongsTo
    {
        return $this->belongsTo(
            LegalDocumentVersion::class,
            'document_version_id',
        );
    }
}
