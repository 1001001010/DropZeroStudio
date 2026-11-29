<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт основную таблицу заказов.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();

            // Уникальный номер заказа, например DZ-2026-000001.
            $table->string('number', 32)->unique();

            // Данные покупателя.
            $table->string('customer_name');
            $table->unsignedBigInteger('telegram_id')->nullable();
            $table->string('telegram_username', 64)->nullable();
            $table->string('telegram_url', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 32)->nullable();

            // Статус заказа.
            $table->string('status', 32)->default('pending');

            // Валюта заказа.
            $table->char('currency', 3)->default('RUB');

            // Финансовые данные на момент оформления заказа.
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('delivery_price', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            // Комментарии.
            $table->text('comment')->nullable();
            $table->text('admin_note')->nullable();

            // Администратор, создавший заказ.
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Даты жизненного цикла заказа.
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Индексы для поиска и фильтрации заказов.
            $table->index('status');
            $table->index('telegram_id');
            $table->index('telegram_username');
            $table->index('phone');
            $table->index('created_at');
            $table->index('paid_at');
        });
    }

    /**
     * Удаляет таблицу заказов.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};