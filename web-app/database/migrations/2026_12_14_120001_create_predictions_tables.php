<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu unggahan file = satu batch.
        Schema::create('prediction_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('model_training_id')->nullable()->constrained('model_trainings')->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('positive')->default(0);
            $table->unsignedInteger('neutral')->default(0);
            $table->unsignedInteger('negative')->default(0);
            $table->unsignedInteger('unpredictable')->default(0);   // tidak ada kata bermakna setelah preprocessing
            $table->timestamps();
        });

        // Riwayat prediksi (rancangan tabel 3): prediksi tunggal (batch_id null) dan hasil per baris file.
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('prediction_batches')->cascadeOnDelete();
            $table->foreignId('model_training_id')->nullable()->constrained('model_trainings')->nullOnDelete();
            $table->text('text');
            $table->enum('sentiment', ['positive', 'neutral', 'negative'])->nullable()->index();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->json('probabilities')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'created_at']);
            $table->index('batch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
        Schema::dropIfExists('prediction_batches');
    }
};
