<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Drop extends Model
{
    use HasFactory, SoftDeletes;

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

    protected $appends = [
        'status',
        'status_label',
    ];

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
     * Возвращает название текущего статуса.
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

    public function skin(): BelongsTo
    {
        return $this->belongsTo(Skin::class)->withTrashed();
    }

    public function toys(): HasMany
    {
        return $this->hasMany(Toy::class);
    }
}