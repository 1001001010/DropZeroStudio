<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Модель пользователя.
 *
 * Хранит данные учётной записи, права администратора
 * и связи с фигурками и заказами.
 *
 * @property int $id
 * @property string $email
 * @property bool $is_admin
 * @property Carbon|null $email_verified_at
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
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
     */
    public function createdOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'created_by');
    }

    /**
     * Возвращает историю изменений статусов заказов.
     */
    public function orderStatusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by');
    }

    /**
     * Возвращает файлы, загруженные пользователем.
     */
    public function uploadedOrderAttachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class, 'uploaded_by');
    }

    /**
     * Возвращает платежи, подтверждённые пользователем.
     */
    public function confirmedPayments(): HasMany
    {
        return $this->hasMany(OrderPayment::class, 'confirmed_by');
    }
}
