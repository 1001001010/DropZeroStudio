<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\{
    Factories\HasFactory,
    Model,
    Relations\BelongsTo,
    Relations\HasMany,
    SoftDeletes,
};
use Illuminate\Support\Carbon;

/**
 * Модель дропа — ограниченной серии коллекционных фигурок.
 *
 * @property int $id
 * @property int $skin_id
 * @property string $name
 * @property int $edition_size
 * @property string $price
 * @property Carbon|null $production_started_at
 * @property Carbon|null $production_completed_at
 * @property Carbon|null $sale_started_at
 * @property Carbon|null $sale_ended_at
 * @property-read string $status
 * @property-read string $status_label
 */
class Drop extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'skin_id',
        'name',
        'edition_size',
        'price',
        'production_started_at',
        'production_completed_at',
        'sale_started_at',
        'sale_ended_at',
    ];

    /**
     * Атрибуты, автоматически добавляемые при сериализации модели.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'status',
        'status_label',
    ];

    /**
     * Приводит атрибуты модели к необходимым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edition_size' => 'integer',
            'price' => 'decimal:2',

            'production_started_at' => 'date',
            'production_completed_at' => 'date',

            'sale_started_at' => 'date',
            'sale_ended_at' => 'date',
        ];
    }

    /**
     * Возвращает текущий статус дропа на основании дат.
     */
    public function getStatusAttribute(): string
    {
        $today = today();

        $productionStarted = $this->production_started_at;
        $productionCompleted = $this->production_completed_at;
        $saleStarted = $this->sale_started_at;
        $saleEnded = $this->sale_ended_at;

        // Дроп ещё не настроен: не заполнены все даты.
        if (
            !$productionStarted ||
            !$productionCompleted ||
            !$saleStarted ||
            !$saleEnded
        ) {
            return 'draft';
        }

        // Производство ещё не началось.
        if ($today->lt($productionStarted)) {
            return 'upcoming';
        }

        // Идёт производство.
        if ($today->betweenIncluded($productionStarted, $productionCompleted)) {
            return 'production';
        }

        // Производство завершено, продажи ещё не начались.
        if ($today->lt($saleStarted)) {
            return 'ready';
        }

        // Идут продажи.
        if ($today->betweenIncluded($saleStarted, $saleEnded)) {
            return 'on_sale';
        }

        // Продажи завершены.
        return 'ended';
    }

    /**
     * Возвращает название текущего статуса дропа.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Не настроен',
            'upcoming' => 'Ожидает производства',
            'production' => 'Изготавливается',
            'ready' => 'Готов к продаже',
            'on_sale' => 'В продаже',
            'ended' => 'Продажи завершены',
            default => 'Неизвестно',
        };
    }

    /**
     * Возвращает скин, к которому относится дроп.
     *
     * Учитывает удалённые скины.
     */
    public function skin(): BelongsTo
    {
        return $this->belongsTo(Skin::class)->withTrashed();
    }

    /**
     * Возвращает фигурки, входящие в дроп.
     */
    public function toys(): HasMany
    {
        return $this->hasMany(Toy::class);
    }
}
