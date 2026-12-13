<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('normalization_dict', function (Blueprint $table) {
            $table->id();
            $table->string('word', 100)->unique();
            $table->string('replacement', 150);
            $table->timestamps();
        });

        Schema::create('stopwords', function (Blueprint $table) {
            $table->id();
            $table->string('word', 100)->unique();
            $table->timestamps();
        });

        Schema::create('preprocessed_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->unique()->constrained()->cascadeOnDelete();
            // Hasil setiap tahap disimpan terpisah agar bisa ditampilkan berdampingan (rancangan 3.1).
            $table->text('case_folding');
            $table->text('cleaning');
            $table->text('normalization');
            $table->text('tokenizing');       // JSON array
            $table->text('stopword_removal'); // kata dipisah spasi
            $table->text('stemming');         // kata dipisah spasi
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preprocessed_reviews');
        Schema::dropIfExists('stopwords');
        Schema::dropIfExists('normalization_dict');
    }
};
