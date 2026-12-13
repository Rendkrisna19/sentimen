<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('reviewer_name');
            $table->string('reviewer_url', 500)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->unsignedTinyInteger('rating')->index();
            $table->text('review_text');
            // Perkiraan tanggal hasil konversi teks relatif ("3 bulan lalu") terhadap tanggal pengambilan data.
            $table->date('review_date')->nullable()->index();
            $table->string('date_text', 50)->nullable();
            $table->boolean('is_edited')->default(false);
            $table->boolean('is_local_guide')->default(false);
            $table->unsignedSmallInteger('image_count')->default(0);
            $table->enum('source', ['import', 'manual'])->default('import');
            // sha1(nama + teks ternormalisasi) untuk pengecekan data duplikat.
            $table->char('content_hash', 40)->unique();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
