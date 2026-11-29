<?php

use Illuminate\Database\{
    Migrations\Migration,
    Schema\Blueprint,
};
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Создаёт таблицу коллекционных фигурок.
     */
    public function up(): void
    {
        Schema::create('toys', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('drop_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('code')->unique();
            $table->string('secret_hash');

            $table->unsignedInteger('number');

            $table->enum('status', [
                'produced',
                'available',
                'sold',
            ])->default('produced');

            $table->timestamp('claimed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Удаляет таблицу коллекционных фигурок.
     */
    public function down(): void
    {
        Schema::dropIfExists('toys');
    }
};
