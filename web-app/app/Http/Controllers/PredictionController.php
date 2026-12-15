<?php

namespace App\Http\Controllers;

use App\Exports\PredictionsExport;
use App\Http\Requests\BulkPredictionRequest;
use App\Models\Label;
use App\Models\Prediction;
use App\Models\PredictionBatch;
use App\Services\Ml\MlServiceException;
use App\Services\Prediction\PredictionFileReader;
use App\Services\Prediction\PredictionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PredictionController extends Controller
{
    private const NO_MODEL = 'Belum ada model aktif. Admin perlu melatih dan mengaktifkan model pada menu Pelatihan & Evaluasi.';

    public function index(Request $request, PredictionService $service): View
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        // Pengguna hanya melihat riwayatnya sendiri; admin melihat semua.
        $own = fn (Builder $q) => $q->when(! $isAdmin, fn ($w) => $w->where('user_id', $user->id));

        $recent = Prediction::query()->tap($own)->whereNull('batch_id')->latest('id')->limit(8)->get()
            ->map(fn (Prediction $p) => $this->present($p))->values();

        $batches = PredictionBatch::query()->tap($own)->with('user:id,name')->latest('id')->paginate(8);

        return view('prediction.index', [
            'model' => $service->activeModel(),
            'recent' => $recent,
            'batches' => $batches,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function single(Request $request, PredictionService $service): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:2000']], [
            'text.required' => 'Tulis kalimat ulasan terlebih dahulu.',
            'text.max' => 'Teks maksimal 2000 karakter.',
        ]);

        $model = $service->activeModel();
        if (! $model) {
            return response()->json(['message' => self::NO_MODEL], 422);
        }

        try {
            $result = $service->single(trim($data['text']), $model, $request->user());
        } catch (MlServiceException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json($this->present($result['prediction']) + ['tokens' => $result['tokens']]);
    }

    public function bulk(BulkPredictionRequest $request, PredictionService $service, PredictionFileReader $reader): RedirectResponse
    {
        $model = $service->activeModel();
        if (! $model) {
            return back()->withErrors(['file' => self::NO_MODEL], 'bulk');
        }

        $file = $request->file('file');

        try {
            $texts = $reader->texts($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
            $batch = $service->bulk($texts, Str::limit($file->getClientOriginalName(), 240, ''), $model, $request->user());
        } catch (\InvalidArgumentException|MlServiceException $e) {
            return back()->withErrors(['file' => $e->getMessage()], 'bulk');
        }

        return redirect()->route('prediction.batch', $batch)->with('toast', [
            'type' => 'success',
            'message' => number_format($batch->total, 0, ',', '.').' ulasan berhasil diprediksi.',
        ]);
    }

    public function batch(Request $request, PredictionBatch $batch): View
    {
        $this->authorizeBatch($request, $batch);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sentiment' => ['nullable', Rule::in([...array_keys(Label::SENTIMENTS), 'unpredictable'])],
        ]);

        $rows = $batch->predictions()
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where('text', 'like', "%{$term}%"))
            ->when($filters['sentiment'] ?? null, fn (Builder $q, $s) => $s === 'unpredictable' ? $q->whereNull('sentiment') : $q->where('sentiment', $s))
            ->orderBy('id')->paginate(15)->withQueryString();

        $data = ['batch' => $batch, 'rows' => $rows, 'filters' => $filters];

        if ($request->header('X-Partial') === 'results') {
            return view('prediction.partials.results', $data);
        }

        return view('prediction.batch', $data + ['model' => $batch->model]);
    }

    public function download(Request $request, PredictionBatch $batch, string $format): BinaryFileResponse
    {
        $this->authorizeBatch($request, $batch);
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        $name = Str::slug(pathinfo($batch->name, PATHINFO_FILENAME) ?: 'prediksi').'-hasil-prediksi.'.$format;

        return Excel::download(new PredictionsExport($batch->id, csv: $format === 'csv'), $name, $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX);
    }

    public function destroyBatch(Request $request, PredictionBatch $batch): RedirectResponse
    {
        $this->authorizeBatch($request, $batch);
        $batch->delete();

        return redirect()->route('prediction.index')->with('toast', ['type' => 'success', 'message' => 'Hasil prediksi dihapus.']);
    }

    public function clearSingles(Request $request): RedirectResponse
    {
        Prediction::whereNull('batch_id')->where('user_id', $request->user()->id)->delete();

        return redirect()->route('prediction.index')->with('toast', ['type' => 'success', 'message' => 'Riwayat prediksi kalimat dihapus.']);
    }

    private function authorizeBatch(Request $request, PredictionBatch $batch): void
    {
        abort_unless($request->user()->hasRole('admin') || $batch->user_id === $request->user()->id, 404);
    }

    /** @return array<string, mixed> */
    private function present(Prediction $p): array
    {
        return [
            'id' => $p->id,
            'text' => $p->text,
            'sentiment' => $p->sentiment,
            'confidence' => $p->confidence,
            'probabilities' => $p->probabilities,
            'time' => $p->created_at?->diffForHumans(),
        ];
    }
}
