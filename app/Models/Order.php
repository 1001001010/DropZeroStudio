<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\{OrderStatus, PaymentStatus};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne};
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Модель заказа.
 *
 * @property int $id
 * @property string $number
 * @property OrderStatus $status
 * @property string $currency
 * @property string $subtotal
 * @property string $delivery_price
 * @property string $discount
 * @property string $total
 */
class Order extends Model
{
    use SoftDeletes;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * Номер заказа, статус и финансовые значения устанавливаются
     * через сервисы, а не напрямую из пользовательского запроса.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'customer_name',
        'telegram_id',
        'telegram_username',
        'telegram_url',
        'email',
        'phone',
        'currency',
        'comment',
        'admin_note',
        'created_by',
        'number',
        'status',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * Денежные значения остаются decimal-строками,
     * чтобы избежать ошибок точности float.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,

            'telegram_id' => 'integer',

            'subtotal' => 'decimal:2',
            'delivery_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',

            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Возвращает товары, входящие в заказ.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Возвращает платёж заказа.
     */
    public function payment(): HasOne
    {
        return $this->hasOne(OrderPayment::class);
    }

    /**
     * Возвращает отправление заказа.
     */
    public function shipment(): HasOne
    {
        return $this->hasOne(OrderShipment::class);
    }

    /**
     * Возвращает историю изменения статусов заказа,
     * отсортированную от новых записей к старым.
     */
    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)
            ->orderByDesc('created_at');
    }

    /**
     * Возвращает администратора, создавшего заказ.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Проверяет, есть ли у заказа успешный платёж.
     *
     * Учитываются полностью оплаченные платежи
     * и платежи с частичным возвратом.
     */
    public function hasSuccessfulPayment(): bool
    {
        return $this->payment()
            ->whereIn('status', [
                PaymentStatus::Paid,
                PaymentStatus::PartiallyRefunded,
            ])
            ->exists();
    }
}