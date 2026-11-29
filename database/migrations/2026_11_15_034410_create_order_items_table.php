<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт таблицу позиций заказов.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();

            // Заказ, к которому относится позиция.
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            // Связи с каталогом.
            $table->foreignId('drop_id')
                ->nullable()
                ->constrained('drops')
                ->nullOnDelete();

            $table->foreignId('skin_id')
                ->nullable()
                ->constrained('skins')
                ->nullOnDelete();

            $table->foreignId('toy_id')
                ->nullable()
                ->constrained('toys')
                ->nullOnDelete();

            // Снимок информации о товаре на момент заказа.
            $table->string('product_name', 255);
            $table->string('drop_name', 255)->nullable();
            $table->string('skin_name', 255)->nullable();
            $table->string('product_code', 64)->nullable();

            // Количество и стоимость.
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);

            // Дополнительные характеристики позиции.
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Поиск позиций по коду товара.
            $table->index('product_code');
        });
    }

    /**
     * Удаляет таблицу позиций заказов.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};