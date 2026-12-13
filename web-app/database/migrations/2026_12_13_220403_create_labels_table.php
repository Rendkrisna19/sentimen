<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('sentiment', ['positive', 'neutral', 'negative'])->index();
            // Sumber label dicatat agar proses pelabelan dapat dipertanggungjawabkan (rancangan 3.2).
            $table->enum('source', ['lexicon', 'rating', 'manual']);
            $table->foreignId('labeled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('labels');
    }
};
