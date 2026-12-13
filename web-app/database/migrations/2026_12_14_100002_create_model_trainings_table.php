<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_trainings', function (Blueprint $table) {
            $table->id();
            $table->uuid('model_key')->unique();
            $table->enum('algorithm', ['naive_bayes', 'svm']);
            $table->unsignedTinyInteger('train_ratio');   // persen data latih, mis. 80 untuk 80:20
            $table->unsignedTinyInteger('ngram_max')->default(1);
            $table->boolean('balanced')->default(false);
            $table->unsignedInteger('n_train');
            $table->unsignedInteger('n_test');
            $table->unsignedInteger('n_features');
            $table->decimal('accuracy', 6, 4);
            $table->decimal('precision', 6, 4);           // weighted
            $table->decimal('recall', 6, 4);              // weighted
            $table->decimal('f1', 6, 4);                  // weighted
            $table->decimal('macro_f1', 6, 4);
            $table->json('confusion_matrix');
            $table->json('report');
            $table->json('class_counts');
            $table->json('top_features')->nullable();
            $table->string('model_path');
            $table->float('duration_seconds')->default(0);
            $table->boolean('is_active')->default(false);
            $table->foreignId('trained_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_trainings');
    }
};
