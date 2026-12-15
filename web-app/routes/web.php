<?php

use App\Http\Controllers\AspectController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DictionaryController;
use App\Http\Controllers\LabelingController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\PreprocessingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisualizationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

/*
 * Role (rancangan 3.7):
 *  - admin     : mengelola data, preprocessing, pelabelan, pelatihan model, dan pengaturan.
 *  - manajemen : hanya melihat dashboard, analisis, visualisasi, prediksi, dan laporan.
 */

// Semua pengguna yang sudah masuk
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

// Admin dan Manajemen: hasil analisis (hanya dibaca)
Route::middleware(['auth', 'verified', 'role:admin|manajemen'])->group(function () {
    Route::get('/aspects', [AspectController::class, 'index'])->name('aspects.index');
    Route::get('/aspects/{aspect}', [AspectController::class, 'show'])->whereNumber('aspect')->name('aspects.show');
    Route::get('/visualization', [VisualizationController::class, 'index'])->name('visualization.index');

    // Laporan: dilihat dan diunduh oleh Admin dan Manajemen
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/pdf', [ReportController::class, 'pdf'])->name('pdf');
        Route::get('/excel', [ReportController::class, 'excel'])->name('excel');
    });

    // Status layanan ML (dipakai halaman Prediksi)
    Route::get('/ml/status', [PreprocessingController::class, 'status'])->name('ml.status');

    // Prediksi: pengguna hanya melihat riwayatnya sendiri, admin melihat semua
    Route::prefix('prediction')->name('prediction.')->group(function () {
        Route::get('/', [PredictionController::class, 'index'])->name('index');
        Route::post('/single', [PredictionController::class, 'single'])->name('single');
        Route::post('/bulk', [PredictionController::class, 'bulk'])->name('bulk');
        Route::delete('/singles', [PredictionController::class, 'clearSingles'])->name('singles.clear');
        Route::get('/batches/{batch}', [PredictionController::class, 'batch'])->name('batch');
        Route::get('/batches/{batch}/download/{format}', [PredictionController::class, 'download'])->name('download');
        Route::delete('/batches/{batch}', [PredictionController::class, 'destroyBatch'])->name('batch.destroy');
    });
});

// Khusus Admin
Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    // Kelola aspek (didaftarkan sebelum /aspects/{aspect} agar 'create' tidak dianggap id)
    Route::get('/aspects/create', [AspectController::class, 'create'])->name('aspects.create');
    Route::post('/aspects/run', [AspectController::class, 'run'])->name('aspects.run');
    Route::post('/aspects', [AspectController::class, 'store'])->name('aspects.store');
    Route::get('/aspects/{aspect}/edit', [AspectController::class, 'edit'])->name('aspects.edit');
    Route::put('/aspects/{aspect}', [AspectController::class, 'update'])->name('aspects.update');
    Route::delete('/aspects/{aspect}', [AspectController::class, 'destroy'])->name('aspects.destroy');

    // Halaman acuan palet warna, tipografi, dan komponen UI.
    Route::view('/style-guide', 'style-guide')->name('style-guide');

    // Data Ulasan
    Route::post('/reviews/import', [ReviewController::class, 'import'])->name('reviews.import');
    Route::delete('/reviews', [ReviewController::class, 'destroyAll'])->name('reviews.destroy-all');
    Route::resource('reviews', ReviewController::class)->except('show');

    // Preprocessing
    Route::prefix('preprocessing')->name('preprocessing.')->group(function () {
        Route::get('/', [PreprocessingController::class, 'index'])->name('index');
        Route::get('/status', [PreprocessingController::class, 'status'])->name('status');
        Route::post('/run', [PreprocessingController::class, 'run'])->name('run');
        Route::post('/preview', [PreprocessingController::class, 'preview'])->name('preview');
        Route::delete('/', [PreprocessingController::class, 'destroy'])->name('destroy');
    });

    // Pengguna dan hak akses
    Route::resource('users', UserController::class)->except('show');

    // Kamus preprocessing (normalisasi dan stopword)
    Route::prefix('dictionary')->name('dictionary.')->where(['type' => 'normalization|stopwords'])->group(function () {
        Route::get('/', [DictionaryController::class, 'index'])->name('index');
        Route::post('/{type}', [DictionaryController::class, 'store'])->name('store');
        Route::post('/{type}/bulk', [DictionaryController::class, 'bulk'])->name('bulk');
        Route::get('/{type}/export', [DictionaryController::class, 'export'])->name('export');
        Route::patch('/{type}/{id}', [DictionaryController::class, 'update'])->name('update')->whereNumber('id');
        Route::delete('/{type}/{id}', [DictionaryController::class, 'destroy'])->name('destroy')->whereNumber('id');
    });

    // Pelabelan
    Route::prefix('labeling')->name('labeling.')->group(function () {
        Route::get('/', [LabelingController::class, 'index'])->name('index');
        Route::post('/auto', [LabelingController::class, 'auto'])->name('auto');
        Route::delete('/', [LabelingController::class, 'clear'])->name('clear');
        Route::patch('/{review}', [LabelingController::class, 'update'])->name('update');
        Route::delete('/{review}', [LabelingController::class, 'destroy'])->name('destroy');
    });

    // Pelatihan dan Evaluasi
    Route::prefix('training')->name('training.')->group(function () {
        Route::get('/', [TrainingController::class, 'index'])->name('index');
        Route::post('/', [TrainingController::class, 'store'])->name('store');
        Route::get('/{model}', [TrainingController::class, 'show'])->name('show');
        Route::post('/{model}/activate', [TrainingController::class, 'activate'])->name('activate');
        Route::delete('/{model}', [TrainingController::class, 'destroy'])->name('destroy');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
