<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт таблицу платежей заказов.
     */
    public function up(): void
    {
        Schema::create('order_payments', function (Blueprint $table): void {
            $table->id();

            // Один заказ — один платёж.
            $table->foreignId('order_id')
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete();

            // Сумма и валюта платежа.
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('RUB');

            // Статус платежа.
            $table->string('status', 32)->default('pending');

            // Способ оплаты и платёжный провайдер.
            $table->string('method', 64)->nullable();
            $table->string('provider', 64)->nullable();
            $table->string('transaction_id', 255)->nullable();

            // Даты проведения платежа и возврата.
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();

            // Чек перевода.
            $table->string('receipt_path')->nullable();
            $table->string('receipt_name')->nullable();
            $table->string('receipt_mime', 100)->nullable();
            $table->unsignedBigInteger('receipt_size')->nullable();

            // Администратор, подтвердивший оплату.
            $table->foreignId('confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Дополнительные данные платежа.
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Индексы для поиска и фильтрации платежей.
            $table->index('status');
            $table->index('method');
            $table->index('provider');
            $table->index('paid_at');
        });
    }

    /**
     * Удаляет таблицу платежей.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};
