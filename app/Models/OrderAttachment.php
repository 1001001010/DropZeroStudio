<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttachmentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Модель вложения заказа.
 *
 * @property int $id
 * @property int $order_payment_id
 * @property int|null $uploaded_by
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size
 * @property AttachmentType $type
 * @property string|null $checksum
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 */
class OrderAttachment extends Model
{
    /**
     * Отключает обновление updated_at.
     *
     * Информация о загрузке файла не редактируется.
     */
    public const UPDATED_AT = null;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_payment_id',
        'uploaded_by',

        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',

        'type',
        'checksum',
        'metadata',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AttachmentType::class,
            'size' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Возвращает заказ, к которому относится файл.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Возвращает платёж, к которому относится файл.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(
            OrderPayment::class,
            'order_payment_id',
        );
    }

    /**
     * Возвращает пользователя, загрузившего файл.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}