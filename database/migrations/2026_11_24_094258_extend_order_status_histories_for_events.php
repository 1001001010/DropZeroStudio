<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Расширяет историю заказа событиями оплаты и доставки.
     */
    public function up(): void
    {
        Schema::table('order_status_histories', function (Blueprint $table): void {
            // Тип события.
            $table->string('event_type', 32)
                ->default('order_status')
                ->after('order_id');

            // Заголовок события.
            $table->string('title', 255)
                ->nullable()
                ->after('event_type');

            // Статус не обязателен для всех типов событий.
            $table->string('new_status', 32)
                ->nullable()
                ->change();
        });
    }

    /**
     * Возвращает исходную структуру таблицы.
     */
    public function down(): void
    {
        // Перед откатом необходимо удалить события без статуса
        // или преобразовать их в события изменения статуса.
        if (Schema::hasColumn('order_status_histories', 'new_status')) {
            \Illuminate\Support\Facades\DB::table('order_status_histories')
                ->whereNull('new_status')
                ->delete();
        }

        Schema::table('order_status_histories', function (Blueprint $table): void {
            $table->string('new_status', 32)
                ->nullable(false)
                ->change();

            $table->dropColumn([
                'event_type',
                'title',
            ]);
        });
    }
};
