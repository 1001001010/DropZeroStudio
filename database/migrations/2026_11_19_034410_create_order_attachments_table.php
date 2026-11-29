<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт таблицу файлов заказов.
     */
    public function up(): void
    {
        Schema::create('order_attachments', function (Blueprint $table): void {
            $table->id();

            // Заказ, к которому относится файл.
            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            // Платёж, к которому может относиться файл.
            $table->foreignId('order_payment_id')
                ->nullable()
                ->constrained('order_payments')
                ->restrictOnDelete();

            // Пользователь, загрузивший файл.
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Диск и путь хранения файла.
            $table->string('disk', 64)->default('local');
            $table->string('path', 1024);

            // Информация об оригинальном файле.
            $table->string('original_name', 255);
            $table->string('mime_type', 127)->nullable();
            $table->unsignedBigInteger('size')->nullable();

            // Категория вложения.
            $table->string('type', 64)->default('other');

            // SHA-256 для проверки целостности и поиска дубликатов.
            $table->char('checksum', 64)->nullable();

            // Дополнительные данные.
            $table->json('metadata')->nullable();

            // История загрузки не редактируется.
            $table->timestamp('created_at')->useCurrent();

            // Индексы для поиска вложений.
            $table->index('type');
            $table->index('checksum');
        });
    }

    /**
     * Удаляет таблицу файлов заказов.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_attachments');
    }
};