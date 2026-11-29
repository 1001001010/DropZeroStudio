<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'email',
    ];

    /**
     * Приведение атрибутов модели к нужным типам.
     */
    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'email_verified_at' => 'datetime',
        ];
    }

    /**
     * Возвращает фигурки пользователя.
     *
     * @return HasMany<Toy, $this>
     */
    public function toys(): HasMany
    {
        return $this->hasMany(Toy::class);
    }

    /**
     * Проверяет, является ли пользователь администратором.
     */
    public function isAdmin(): bool
    {
        return $this->is_admin;
    }

    /**
     * Возвращает заказы, созданные пользователем.
     *
     * @return HasMany<Order, $this>
     */
    public function createdOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'created_by');
    }

    /**
     * Возвращает историю изменений статусов заказов.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function orderStatusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by');
    }

    /**
     * Возвращает файлы, загруженные пользователем.
     *
     * @return HasMany<OrderAttachment, $this>
     */
    public function uploadedOrderAttachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class, 'uploaded_by');
    }

    /**
     * Возвращает платежи, подтверждённые пользователем.
     *
     * @return HasMany<OrderPayment, $this>
     */
    public function confirmedPayments(): HasMany
    {
        return $this->hasMany(OrderPayment::class, 'confirmed_by');
    }
}