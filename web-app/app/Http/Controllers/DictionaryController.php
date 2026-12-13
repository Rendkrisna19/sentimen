<?php

namespace App\Http\Controllers;

use App\Models\NormalizationEntry;
use App\Models\Stopword;
use App\Services\Dictionary\DictionaryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DictionaryController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(private DictionaryService $dictionary) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), DictionaryService::TYPES, true) ? $request->query('tab') : 'normalization';
        $q = trim((string) $request->query('q', ''));

        $rows = $this->query($tab)
            ->when($q !== '', fn (Builder $b) => $b->where(fn ($w) => $w
                ->where('word', 'like', "%{$q}%")
                ->when($tab === 'normalization', fn ($x) => $x->orWhere('replacement', 'like', "%{$q}%"))))
            ->orderBy('word')
            ->paginate(self::PER_PAGE)->withQueryString();

        $data = ['tab' => $tab, 'rows' => $rows, 'q' => $q];

        if ($request->header('X-Partial') === 'results') {
            return view('dictionary.partials.results', $data);
        }

        return view('dictionary.index', $data + [
            'counts' => ['normalization' => NormalizationEntry::count(), 'stopwords' => Stopword::count()],
            'stale' => $this->dictionary->isStale(),
            'negations' => DictionaryService::NEGATIONS,
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $data = $this->validated($request, $type);
        DictionaryService::model($type)::create($data);
        $this->dictionary->markChanged();

        return redirect()->route('dictionary.index', ['tab' => $type])->with('toast', ['type' => 'success', 'message' => 'Kata ditambahkan ke kamus.']);
    }

    public function bulk(Request $request, string $type): RedirectResponse
    {
        $text = $request->validate(['bulk' => ['required', 'string', 'max:60000']], [
            'bulk.required' => 'Isi daftar kata terlebih dahulu.',
            'bulk.max' => 'Daftar terlalu panjang (maksimal 60.000 karakter).',
        ])['bulk'];

        ['valid' => $valid, 'invalid' => $invalid] = $this->dictionary->parseBulk($type, $text);

        $now = now();
        $added = 0;
        foreach (array_chunk($valid, 500) as $chunk) {
            $added += DictionaryService::model($type)::insertOrIgnore(array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk));
        }
        if ($added) {
            $this->dictionary->markChanged();
        }

        $parts = [number_format($added, 0, ',', '.').' kata ditambahkan'];
        if ($existing = count($valid) - $added) {
            $parts[] = $existing.' sudah ada';
        }
        if ($invalid) {
            $parts[] = $invalid.' baris tidak valid dilewati';
        }

        return redirect()->route('dictionary.index', ['tab' => $type])->with('toast', [
            'type' => $added ? 'success' : 'info',
            'message' => implode(', ', $parts).'.',
        ]);
    }

    public function update(Request $request, string $type, int $id): JsonResponse
    {
        $entry = DictionaryService::model($type)::findOrFail($id);
        $entry->update($this->validated($request, $type, $id));
        $this->dictionary->markChanged();

        return response()->json($entry->only(['word', 'replacement']));
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        DictionaryService::model($type)::findOrFail($id)->delete();
        $this->dictionary->markChanged();

        return back()->with('toast', ['type' => 'success', 'message' => 'Kata dihapus dari kamus.']);
    }

    public function export(string $type): StreamedResponse
    {
        $name = $type === 'stopwords' ? 'stopword' : 'normalisasi';

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8 dengan benar
            fputcsv($out, $type === 'stopwords' ? ['stopword'] : ['kata_tidak_baku', 'kata_baku'], ',', '"', '');
            $this->query($type)->orderBy('word')->each(fn ($row) => fputcsv($out, $type === 'stopwords' ? [$row->word] : [$row->word, $row->replacement], ',', '"', ''));
            fclose($out);
        }, "kamus-$name.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(string $type): Builder
    {
        return DictionaryService::model($type)::query();
    }

    /** @return array<string, string> */
    private function validated(Request $request, string $type, ?int $ignoreId = null): array
    {
        $request->merge(array_map([DictionaryService::class, 'clean'], $request->only(['word', 'replacement'])));
        $table = $type === 'stopwords' ? 'stopwords' : 'normalization_dict';

        $rules = ['word' => ['required', 'string', 'max:100', 'regex:'.DictionaryService::WORD_RULE, Rule::unique($table, 'word')->ignore($ignoreId)]];
        if ($type === 'stopwords') {
            $rules['word'][] = fn ($attribute, $value, $fail) => in_array($value, DictionaryService::NEGATIONS, true)
                ? $fail('Kata negasi ("'.$value.'") menentukan arah sentimen sehingga tidak boleh dijadikan stopword.')
                : null;
        } else {
            $rules['replacement'] = ['required', 'string', 'max:150', 'regex:'.DictionaryService::PHRASE_RULE, 'different:word'];
        }

        return Validator::make($request->all(), $rules, [
            'word.required' => 'Kata wajib diisi.',
            'word.regex' => 'Kata hanya boleh berisi huruf a-z tanpa spasi, angka, atau tanda baca (preprocessing sudah membersihkannya).',
            'word.unique' => 'Kata ini sudah ada di kamus.',
            'word.max' => 'Kata terlalu panjang (maksimal 100 karakter).',
            'replacement.required' => 'Kata baku wajib diisi.',
            'replacement.regex' => 'Kata baku hanya boleh berisi huruf a-z dan spasi antarkata.',
            'replacement.different' => 'Kata baku tidak boleh sama dengan kata tidak baku.',
            'replacement.max' => 'Kata baku terlalu panjang (maksimal 150 karakter).',
        ])->validate();
    }
}
