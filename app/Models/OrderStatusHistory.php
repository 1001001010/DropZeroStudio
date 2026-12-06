<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Модель истории изменения статусов заказа.
 *
 * Хранит события, связанные с изменением состояния заказа.
 *
 * @property int $id
 * @property int $order_id
 * @property string $event_type
 * @property string|null $event_key
 * @property string $title
 * @property OrderStatus|null $old_status
 * @property OrderStatus|null $new_status
 * @property string|null $comment
 * @property int|null $changed_by
 * @property Carbon $created_at
 */
class OrderStatusHistory extends Model
{
    /**
     * Отключает обновление updated_at.
     *
     * Исторические события неизменяемы.
     */
    public const UPDATED_AT = null;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'event_type',
        'event_key',
        'title',
        'old_status',
        'new_status',
        'comment',
        'changed_by',
        'created_at',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_status' => OrderStatus::class,
            'new_status' => OrderStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Возвращает заказ, к которому относится событие.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Возвращает пользователя, изменившего статус заказа.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}