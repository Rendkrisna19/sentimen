<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->json('keywords');                                   // daftar kata kunci (rancangan 3.4)
            $table->unsignedTinyInteger('threshold')->default(60);      // batas % ulasan negatif untuk rekomendasi (rancangan 3.5)
            $table->text('recommendation')->nullable();                 // isi saran perbaikan pada laporan
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamp('analyzed_at')->nullable();               // null = kata kunci baru/diubah, perlu dianalisis ulang
            $table->timestamps();
        });

        Schema::create('review_aspect', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('aspect_id')->constrained()->cascadeOnDelete();
            $table->unique(['review_id', 'aspect_id']);
            $table->index('aspect_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_aspect');
        Schema::dropIfExists('aspects');
    }
};
