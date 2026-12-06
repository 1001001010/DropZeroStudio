<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Модель позиции заказа.
 *
 * Хранит снимок информации о товаре на момент оформления заказа.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $drop_id
 * @property int|null $skin_id
 * @property int|null $toy_id
 * @property string $product_name
 * @property string|null $drop_name
 * @property string|null $skin_name
 * @property string|null $product_code
 * @property int $quantity
 * @property string $unit_price
 * @property string $total_price
 * @property array<string, mixed>|null $metadata
 */
class OrderItem extends Model
{
    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'drop_id',
        'skin_id',
        'toy_id',
        'order_id',

        'product_name',
        'drop_name',
        'skin_name',
        'product_code',

        'quantity',
        'unit_price',
        'total_price',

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
            'quantity' => 'integer',

            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',

            'metadata' => 'array',
        ];
    }

    /**
     * Возвращает заказ, которому принадлежит позиция.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Возвращает связанный дроп из каталога.
     */
    public function drop(): BelongsTo
    {
        return $this->belongsTo(Drop::class);
    }

    /**
     * Возвращает связанный скин.
     */
    public function skin(): BelongsTo
    {
        return $this->belongsTo(Skin::class);
    }

    /**
     * Возвращает связанную физическую фигурку.
     */
    public function toy(): BelongsTo
    {
        return $this->belongsTo(Toy::class);
    }
}