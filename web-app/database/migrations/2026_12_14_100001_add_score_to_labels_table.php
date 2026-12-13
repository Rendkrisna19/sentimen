<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('labels', function (Blueprint $table) {
            // Skor leksikon disimpan agar keputusan label otomatis bisa ditelusuri.
            $table->smallInteger('score')->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('labels', fn (Blueprint $table) => $table->dropColumn('score'));
    }
};
