<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт историю изменения статусов заказов.
     */
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table): void {
            $table->id();

            // Заказ, к которому относится событие.
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            // Предыдущий и новый статусы.
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32);

            // Комментарий к изменению.
            $table->text('comment')->nullable();

            // Пользователь, изменивший статус.
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // История событий не редактируется.
            $table->timestamp('created_at')->useCurrent();

            // Индексы для поиска и получения истории.
            $table->index('new_status');
            $table->index(['order_id', 'created_at']);
        });
    }

    /**
     * Удаляет таблицу истории статусов.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};