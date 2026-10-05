<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('brand');
            $table->string('category'); // Foundation, Concealer, Blush, Bronzer, Lipstick, Cleanser, Moisturizer, Serum, Sunscreen
            $table->text('description');
            $table->decimal('price', 8, 2);
            $table->string('skin_type')->nullable(); // e.g. All, Oily, Dry, Combination, Sensitive, Normal
            $table->string('skin_concerns')->nullable(); // e.g. Acne, Dryness, Redness, Anti-aging, Dark Spots
            $table->string('undertone')->nullable(); // Warm, Cool, Neutral, All
            $table->string('shade')->nullable(); // Fair, Medium, Deep, Rose Pink, Coral Glow, etc.
            $table->string('finish')->nullable(); // Matte, Dewy, Satin, Radiant, Natural
            $table->text('ingredients')->nullable();
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
