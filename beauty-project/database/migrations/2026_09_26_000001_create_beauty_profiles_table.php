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
        Schema::create('beauty_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('skin_type')->nullable(); // Dry, Oily, Combination, Normal, Sensitive
            $table->string('skin_tone')->nullable(); // Fair, Light, Medium, Tan, Deep, etc.
            $table->string('undertone')->nullable(); // Warm, Cool, Neutral
            $table->json('skin_concerns')->nullable(); // Acne, Dark Spots, Dryness, Redness, Oiliness, Uneven Skin Tone
            $table->string('budget')->nullable(); // $, $$, $$$, $$$$
            $table->string('makeup_preference')->nullable(); // Minimal, Natural, Full Glam, Soft Glam
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beauty_profiles');
    }
};
