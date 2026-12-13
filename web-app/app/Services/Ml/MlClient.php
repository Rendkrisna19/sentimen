<?php

namespace App\Services\Ml;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien HTTP untuk layanan machine learning (FastAPI) di folder ml-service.
 */
class MlClient
{
    private function http(?int $timeout = null): PendingRequest
    {
        return Http::baseUrl(config('services.ml.url'))
            ->timeout($timeout ?? config('services.ml.timeout'))
            ->connectTimeout(3)
            ->acceptJson()
            ->asJson();
    }

    /**
     * @return array{online: bool, version?: string, message?: string}
     */
    public function health(): array
    {
        try {
            $response = $this->http(3)->get('/health');

            return $response->successful()
                ? ['online' => true, 'version' => $response->json('version')]
                : ['online' => false, 'message' => 'Layanan ML merespons dengan error '.$response->status().'.'];
        } catch (ConnectionException) {
            return ['online' => false, 'message' => 'Layanan ML tidak dapat dihubungi.'];
        }
    }

    /**
     * Jalankan pipeline pra-pemrosesan untuk sekumpulan teks.
     *
     * @param  list<array{id: int|string, text: string}>  $items
     * @param  array<string, string>  $normalization
     * @param  list<string>  $stopwords
     * @return list<array<string, mixed>>
     *
     * @throws MlServiceException
     */
    public function preprocess(array $items, array $normalization, array $stopwords): array
    {
        try {
            $response = $this->http()->post('/preprocess', [
                'items' => $items,
                'normalization' => (object) $normalization,
                'stopwords' => $stopwords,
            ]);
        } catch (ConnectionException) {
            throw new MlServiceException('Layanan ML tidak dapat dihubungi. Jalankan ml-service\run.bat terlebih dahulu.');
        }

        if ($response->failed()) {
            throw new MlServiceException('Layanan ML gagal memproses data (HTTP '.$response->status().').');
        }

        return $response->json('results');
    }

    /**
     * Label sentimen otomatis dengan leksikon InSet.
     *
     * @param  list<array{id: int, tokens: list<string>}>  $items
     * @return array<int, array{score: int, sentiment: string}>  dikunci dengan id ulasan
     *
     * @throws MlServiceException
     */
    public function labelLexicon(array $items): array
    {
        $results = $this->post('/label/lexicon', ['items' => $items])->json('results');

        return collect($results)->mapWithKeys(fn ($r) => [$r['id'] => ['score' => $r['score'], 'sentiment' => $r['sentiment']]])->all();
    }

    /**
     * Latih dan evaluasi satu model.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws MlServiceException
     */
    public function train(array $payload): array
    {
        return $this->post('/train', $payload)->json();
    }

    /**
     * Prediksi sentimen dengan model terlatih (teks dipreprocessing di layanan ML).
     *
     * @param  list<array{id: int|string, text: string}>  $items
     * @param  array<string, string>  $normalization
     * @param  list<string>  $stopwords
     * @return list<array{id: int|string, sentiment: ?string, confidence: ?float, probabilities: ?array<string, float>, tokens: list<string>}>
     *
     * @throws MlServiceException
     */
    public function predict(array $items, string $modelKey, array $normalization, array $stopwords): array
    {
        return $this->post('/predict', [
            'model_key' => $modelKey,
            'items' => $items,
            'normalization' => (object) $normalization,
            'stopwords' => $stopwords,
        ])->json('results');
    }

    public function deleteModel(string $modelKey): void
    {
        try {
            $this->http(10)->delete('/models/'.$modelKey);
        } catch (ConnectionException) {
            // File model yatim di folder models tidak mengganggu; riwayat di database tetap dihapus.
        }
    }

    /** @throws MlServiceException */
    private function post(string $path, array $payload): Response
    {
        try {
            $response = $this->http()->post($path, $payload);
        } catch (ConnectionException) {
            throw new MlServiceException('Layanan ML tidak dapat dihubungi. Jalankan ml-service\\run.bat terlebih dahulu.');
        }

        if ($response->failed()) {
            $detail = $response->json('detail');

            throw new MlServiceException(
                is_string($detail) ? $detail : 'Layanan ML gagal memproses data (HTTP '.$response->status().').'
            );
        }

        return $response;
    }
}
