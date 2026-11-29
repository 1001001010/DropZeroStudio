<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт таблицу истории согласий пользователей.
     */
    public function up(): void
    {
        Schema::create('user_consents', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('document_version_id')
                ->constrained('legal_document_versions')
                ->restrictOnDelete();

            // Заказ, к которому относится акцепт оферты.
            $table->unsignedBigInteger('order_id')->nullable();

            // Идентификатор регистрации до создания аккаунта.
            $table->uuid('registration_uuid')->nullable();

            // Источник получения согласия: registration, checkout и т. д.
            $table->string('source', 30)->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('accepted_at');
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'accepted_at']);
            $table->index(['document_version_id', 'accepted_at']);
            $table->index('order_id');
            $table->index('registration_uuid');
        });
    }

    /**
     * Удаляет таблицу истории согласий.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_consents');
    }
};
