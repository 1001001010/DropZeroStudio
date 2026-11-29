<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Добавляет ключ защиты от дублирующихся событий.
     */
    public function up(): void
    {
        Schema::table('order_status_histories', function (Blueprint $table): void {
            $table->string('event_key', 64)
                ->nullable()
                ->unique()
                ->after('event_type');
        });
    }

    /**
     * Удаляет ключ событий.
     */
    public function down(): void
    {
        Schema::table('order_status_histories', function (Blueprint $table): void {
            $table->dropUnique(['event_key']);
            $table->dropColumn('event_key');
        });
    }
};