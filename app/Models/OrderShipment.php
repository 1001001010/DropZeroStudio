<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Модель отправления заказа.
 *
 * Хранит информацию о доставке, получателе, тарифе и отслеживании отправления.
 *
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property string|null $provider_order_id
 * @property string|null $tracking_number
 * @property ShipmentStatus $status
 * @property string $recipient_name
 * @property string $phone
 * @property string $country
 * @property string $city
 * @property string|null $postal_code
 * @property string $address
 * @property int|null $from_city_code
 * @property int|null $to_city_code
 * @property string|null $from_city
 * @property string|null $to_city
 * @property string|null $delivery_mode
 * @property int|null $tariff_code
 * @property string|null $tariff_name
 * @property string|null $pickup_point_code
 * @property string|null $pickup_point_address
 * @property int $weight
 * @property int|null $length
 * @property int|null $width
 * @property int|null $height
 * @property string $delivery_cost
 * @property string $currency
 * @property string|null $label_path
 * @property array<string, mixed>|null $shipping_data
 * @property Carbon|null $shipped_at
 * @property Carbon|null $delivered_at
 */
class OrderShipment extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        // Основные данные отправления.
        'provider',
        'provider_order_id',
        'tracking_number',
        'status',

        // Получатель.
        'recipient_name',
        'phone',
        'country',
        'city',
        'postal_code',
        'address',

        // Города отправления и получения в системе СДЭК.
        'from_city_code',
        'to_city_code',
        'from_city',
        'to_city',

        // Способ и тариф доставки.
        'delivery_mode',
        'tariff_code',
        'tariff_name',

        // Пункт выдачи заказа.
        'pickup_point_code',
        'pickup_point_address',

        // Параметры посылки.
        'weight',
        'length',
        'width',
        'height',

        // Стоимость и документы.
        'delivery_cost',
        'currency',
        'label_path',

        // Дополнительные данные API СДЭК.
        'shipping_data',

        // Даты отправления и доставки.
        'shipped_at',
        'delivered_at',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,

            // Коды и числовые параметры посылки.
            'from_city_code' => 'integer',
            'to_city_code' => 'integer',
            'tariff_code' => 'integer',
            'weight' => 'integer',
            'length' => 'integer',
            'width' => 'integer',
            'height' => 'integer',

            // Денежные значения.
            'delivery_cost' => 'decimal:2',

            // JSON с дополнительными данными СДЭК.
            'shipping_data' => 'array',

            // Даты.
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * Возвращает заказ, к которому относится отправление.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
