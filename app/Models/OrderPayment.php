<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\{PaymentMethod, PaymentStatus};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Carbon;

/**
 * Модель платежа заказа.
 *
 * Хранит информацию об оплате, её статусе и подтверждающих документах.
 *
 * @property int $id
 * @property int $order_id
 * @property string $amount
 * @property string $currency
 * @property PaymentStatus $status
 * @property PaymentMethod|null $method
 * @property string|null $provider
 * @property string|null $transaction_id
 * @property Carbon|null $paid_at
 * @property Carbon|null $refunded_at
 * @property string|null $receipt_path
 * @property string|null $receipt_name
 * @property string|null $receipt_mime
 * @property int|null $receipt_size
 * @property int|null $confirmed_by
 * @property array<string, mixed>|null $metadata
 */
class OrderPayment extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'amount',
        'currency',
        'status',
        'method',
        'provider',
        'transaction_id',
        'paid_at',
        'refunded_at',

        // Чек банковского перевода.
        'receipt_path',
        'receipt_name',
        'receipt_mime',
        'receipt_size',

        // Администратор, подтвердивший оплату.
        'confirmed_by',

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
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'method' => PaymentMethod::class,

            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',

            'receipt_size' => 'integer',

            'metadata' => 'array',
        ];
    }

    /**
     * Возвращает заказ, к которому относится платёж.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Возвращает администратора, подтвердившего оплату.
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Возвращает файлы, прикреплённые к платежу.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }
}
