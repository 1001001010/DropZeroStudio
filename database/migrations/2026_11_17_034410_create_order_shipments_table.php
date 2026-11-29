<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт таблицу отправлений заказов.
     */
    public function up(): void
    {
        Schema::create('order_shipments', function (Blueprint $table): void {
            $table->id();

            // Заказ, к которому относится отправление.
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            // Служба доставки и её идентификаторы.
            $table->string('provider', 64)->nullable();
            $table->string('provider_order_id', 255)->nullable();
            $table->string('tracking_number', 255)->nullable();

            // Статус доставки.
            $table->string('status', 32)->default('not_shipped');

            // Данные получателя.
            $table->string('recipient_name', 255)->nullable();
            $table->string('phone', 32)->nullable();

            // Адрес доставки.
            $table->string('country', 100)->nullable();
            $table->string('city', 150)->nullable();
            $table->string('postal_code', 32)->nullable();
            $table->text('address')->nullable();

            // Дополнительные данные службы доставки.
            $table->json('shipping_data')->nullable();

            // Даты отправления и получения.
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            $table->timestamps();

            // Индексы для поиска и синхронизации отправлений.
            $table->index('provider');
            $table->index('provider_order_id');
            $table->index('tracking_number');
            $table->index('status');
            $table->index('shipped_at');
            $table->index('delivered_at');
        });
    }

    /**
     * Удаляет таблицу отправлений.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_shipments');
    }
};
