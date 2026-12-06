<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\{Model, SoftDeletes};
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Модель физической коллекционной фигурки.
 *
 * Хранит уникальный код фигурки, данные для её активации
 * и информацию о владельце.
 *
 * @property int $id
 * @property int $drop_id
 * @property int|null $user_id
 * @property string $code
 * @property string $secret_hash
 * @property int $number
 * @property string $status
 * @property Carbon|null $claimed_at
 */
class Toy extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'drop_id',
        'user_id',
        'code',
        'secret_hash',
        'number',
        'status',
        'claimed_at',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'claimed_at' => 'datetime',
        ];
    }

    /**
     * Атрибуты, исключённые из сериализации модели.
     *
     * Секретный хеш используется только серверной логикой
     * и никогда не должен передаваться клиенту.
     */
    protected $hidden = [
        'secret_hash',
    ];

    /**
     * Возвращает дроп, к которому относится фигурка.
     */
    public function drop(): BelongsTo
    {
        return $this->belongsTo(Drop::class);
    }

    /**
     * Возвращает пользователя, которому принадлежит фигурка.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}