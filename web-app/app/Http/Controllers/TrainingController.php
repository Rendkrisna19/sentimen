<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\ModelTraining;
use App\Services\Ml\MlServiceException;
use App\Services\Training\TrainingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrainingController extends Controller
{
    public function index(TrainingService $training): View
    {
        $models = ModelTraining::query()->latest('id')->paginate(10);

        // Seluruh riwayat (maksimal 30 terbaru) untuk grafik perbandingan skenario.
        $chart = ModelTraining::query()->latest('id')->limit(30)->get()->reverse()->values()
            ->map(fn (ModelTraining $m) => [
                'label' => '#'.$m->id.' '.$m->scenario(),
                'accuracy' => round($m->accuracy * 100, 1),
                'f1' => round($m->f1 * 100, 1),
                'macro_f1' => round($m->macro_f1 * 100, 1),
            ]);

        return view('training.index', [
            'models' => $models,
            'chart' => $chart,
            'readiness' => $training->readiness(),
            'active' => ModelTraining::where('is_active', true)->first(),
        ]);
    }

    public function store(Request $request, TrainingService $training): RedirectResponse
    {
        $data = $request->validate([
            'algorithm' => ['required', Rule::in(['naive_bayes', 'svm', 'both'])],
            'ratio' => ['required', Rule::in([70, 80, 90])],
            'ngram' => ['required', Rule::in([1, 2])],
            'balanced' => ['nullable', 'boolean'],
        ], [
            'algorithm.required' => 'Pilih algoritma.',
            'ratio.in' => 'Rasio data latih dan uji tidak valid.',
        ]);

        $readiness = $training->readiness();
        if (! $readiness['ready']) {
            return back()->withErrors(['train' => implode(' ', $readiness['issues'])]);
        }

        try {
            $models = $training->train([
                'algorithm' => $data['algorithm'],
                'ratio' => (int) $data['ratio'],
                'ngram' => (int) $data['ngram'],
                'balanced' => (bool) ($data['balanced'] ?? false),
            ], $request->user());
        } catch (MlServiceException $e) {
            return back()->withErrors(['train' => $e->getMessage()])->withInput();
        }

        $last = $models->last();

        return redirect()->route('training.show', $last)->with('toast', [
            'type' => 'success',
            'message' => $models->count() > 1
                ? 'Dua model berhasil dilatih. Bandingkan hasilnya pada riwayat.'
                : 'Model '.$last->algorithmName().' berhasil dilatih.',
        ]);
    }

    public function show(ModelTraining $model): View
    {
        return view('training.show', [
            'model' => $model,
            'sentiments' => Label::SENTIMENTS,
            'classes' => ['negative', 'neutral', 'positive'],
        ]);
    }

    public function activate(ModelTraining $model, TrainingService $training): RedirectResponse
    {
        $training->activate($model);

        return back()->with('toast', ['type' => 'success', 'message' => 'Model #'.$model->id.' dipakai untuk prediksi.']);
    }

    public function destroy(ModelTraining $model, TrainingService $training): RedirectResponse
    {
        $training->delete($model);

        return redirect()->route('training.index')->with('toast', ['type' => 'success', 'message' => 'Model dihapus.']);
    }
}
