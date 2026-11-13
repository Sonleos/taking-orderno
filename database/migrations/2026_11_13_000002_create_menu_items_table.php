<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_category_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('description', 500)->nullable();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_available')->default(true);
            $table->string('image_url', 2048)->nullable();
            $table->json('allergens')->nullable();
            $table->unsignedSmallInteger('prep_minutes')->default(10);
            $table->timestamps();

            // Consulta principal del menú: categoría activa + producto disponible.
            $table->index(['menu_category_id', 'is_available', 'stock']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
