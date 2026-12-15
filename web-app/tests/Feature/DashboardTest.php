<?php

namespace Tests\Feature;

use App\Models\Aspect;
use App\Models\Label;
use App\Models\ModelTraining;
use App\Models\Review;
use App\Services\Dashboard\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function review(string $name, int $rating, ?string $sentiment, ?string $date, string $text = 'ulasan'): Review
    {
        $review = Review::create(['reviewer_name' => $name, 'rating' => $rating, 'review_text' => "$text $name", 'review_date' => $date]);
        if ($sentiment) {
            Label::create(['review_id' => $review->id, 'sentiment' => $sentiment, 'source' => 'manual']);
        }

        return $review;
    }

    /** 6 ulasan: 3 positif, 1 netral, 2 negatif (satu belum berlabel di luar hitungan sentimen). */
    private function seedData(): array
    {
        $queue = Aspect::create(['name' => 'Antrean', 'keywords' => ['antri']]);
        $doctor = Aspect::create(['name' => 'Dokter', 'keywords' => ['dokter']]);

        $a = $this->review('Ani', 5, 'positive', '2026-12-10');
        $b = $this->review('Budi', 4, 'positive', '2026-11-20');
        $c = $this->review('Cici', 3, 'neutral', '2026-06-15');
        $d = $this->review('Dedi', 1, 'negative', '2026-12-05', 'antrian lama');
        $e = $this->review('Eka', 2, 'negative', '2026-02-01', 'dokter judes');
        $f = $this->review('Feri', 5, 'positive', '2025-10-01');
        $this->review('Gita', 4, null, '2026-12-01');   // belum berlabel

        $queue->reviews()->attach([$d->id, $c->id]);
        $doctor->reviews()->attach([$a->id, $e->id]);

        return compact('queue', 'doctor');
    }

    private function dashboardPayload(string $html): array
    {
        preg_match('/<script type="application\/json" id="dashboard-data">(.*?)<\/script>/s', $html, $m);

        return json_decode(html_entity_decode($m[1] ?? 'null', ENT_QUOTES), true);
    }

    public function test_both_roles_can_open_dashboard_and_guests_cannot(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs($this->admin())->get('/dashboard')->assertOk()->assertSee('Dashboard Analisis Sentimen');
        $this->actingAs($this->manager())->get('/dashboard')->assertOk();
    }

    public function test_empty_database_shows_empty_state(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertOk()->assertSee('Belum ada data ulasan')->assertSee('Impor Data Ulasan');
        $this->actingAs($this->manager())->get('/dashboard')->assertOk()->assertSee('Belum ada data ulasan')->assertDontSee('Impor Data Ulasan');
    }

    public function test_numbers_come_from_the_database_not_demo_data(): void
    {
        $this->seedData();

        $page = $this->actingAs($this->admin())->get('/dashboard')->assertOk();
        $page->assertSee('Distribusi Sentimen')->assertSee('Tren Sentimen per')->assertSee('Ulasan Negatif Terbaru')
            ->assertDontSee('Data contoh')->assertDontSee('1.248')->assertDontSee('87,4%');

        $report = app(DashboardService::class)->build(null, null, null, null);
        $this->assertSame(7, $report['total']);
        $this->assertSame(6, $report['labeled']);
        $this->assertSame(['positive' => 3, 'neutral' => 1, 'negative' => 2], $report['sentiment']);
        $this->assertSame(['positive' => 50.0, 'neutral' => 16.7, 'negative' => 33.3], $report['percent']);
        $this->assertSame(3.43, $report['avg_rating']);   // (5+4+3+1+2+5+4) / 7

        $page->assertSee('7')->assertSee('50,0%')->assertSee('33,3%')->assertSee('3,4');
    }

    public function test_rating_and_aspect_filters_apply_everywhere(): void
    {
        ['queue' => $queue] = $this->seedData();
        $service = app(DashboardService::class);

        $five = $service->build(null, null, 5, null);
        $this->assertSame([2, 2, ['positive' => 2, 'neutral' => 0, 'negative' => 0]], [$five['total'], $five['labeled'], $five['sentiment']]);
        $this->assertCount(0, $five['negatives']);

        $byAspect = $service->build(null, null, null, $queue->id);
        $this->assertSame([2, ['positive' => 0, 'neutral' => 1, 'negative' => 1]], [$byAspect['total'], $byAspect['sentiment']]);
        $this->assertSame(['Dedi'], $byAspect['negatives']->pluck('reviewer_name')->all());

        $both = $service->build(null, null, 1, $queue->id);
        $this->assertSame([1, 1], [$both['total'], $both['sentiment']['negative']]);

        $this->actingAs($this->admin())->get('/dashboard?rating=1')->assertOk()->assertSee('Reset filter')->assertSee('Dedi')->assertDontSee('Eka');
        $this->actingAs($this->admin())->get("/dashboard?aspect={$queue->id}")->assertSee('name="aspect" value="'.$queue->id.'"', false);
    }

    public function test_period_presets_count_back_from_the_latest_review_date(): void
    {
        $this->seedData();   // ulasan terbaru: 2026-12-10

        $payload = fn ($query) => $this->dashboardPayload($this->actingAs($this->admin())->get("/dashboard?$query")->getContent());

        $three = $payload('period=3');   // 2026-09-11 s.d. 2026-12-10 -> Ani, Budi, Dedi, Gita
        $this->assertSame(2, $three['distribution']['positive']);
        $this->assertSame(1, $three['distribution']['negative']);
        $this->assertSame(['2026-11', '2026-12'], array_column($three['trend']['rows'], 'key'));

        $twelve = $payload('period=12');
        $this->assertSame(['positive' => 2, 'neutral' => 1, 'negative' => 2], $twelve['distribution']);   // Feri (2025-10-01) di luar 12 bulan terakhir
    }

    public function test_custom_range_and_validation(): void
    {
        $this->seedData();
        $admin = $this->admin();

        $page = $this->actingAs($admin)->get('/dashboard?period=custom&from=2026-11-01&to=2026-12-31')->assertOk();
        $this->assertSame(['positive' => 2, 'neutral' => 0, 'negative' => 1], $this->dashboardPayload($page->getContent())['distribution']);
        $page->assertSee('name="from"', false)->assertSee('value="2026-11-01"', false)->assertSee('01 Nov 2026 – 31 Des 2026');

        $this->actingAs($admin)->get('/dashboard?period=custom&from=2026-12-31&to=2026-11-01')->assertSessionHasErrors('to');
        $this->actingAs($admin)->get('/dashboard?period=besok')->assertSessionHasErrors('period');
        $this->actingAs($admin)->get('/dashboard?rating=9')->assertSessionHasErrors('rating');
        $this->actingAs($admin)->get('/dashboard?aspect=999')->assertSessionHasErrors('aspect');

        // Kustom tanpa tanggal sama dengan semua periode.
        $all = $this->dashboardPayload($this->actingAs($admin)->get('/dashboard?period=custom')->getContent());
        $this->assertSame(['positive' => 3, 'neutral' => 1, 'negative' => 2], $all['distribution']);
    }

    public function test_filter_without_matches_shows_reset_option(): void
    {
        $this->seedData();

        $this->actingAs($this->admin())->get('/dashboard?period=custom&from=2030-01-01&to=2030-12-31')
            ->assertOk()->assertSee('Tidak ada ulasan yang sesuai filter')->assertSee('Reset Filter');
    }

    public function test_latest_negative_reviews_are_newest_first_with_aspects_and_role_link(): void
    {
        $this->seedData();
        foreach (range(1, 6) as $i) {
            $this->review("Pasien$i", 1, 'negative', '2026-10-0'.$i);
        }

        $negatives = app(DashboardService::class)->build(null, null, null, null)['negatives'];
        $this->assertCount(5, $negatives, 'maksimal lima ulasan');
        $this->assertSame('Dedi', $negatives->first()->reviewer_name, 'ulasan negatif terbaru berdasarkan tanggal');
        $this->assertSame(['Antrean'], $negatives->first()->aspects->pluck('name')->all());

        $this->actingAs($this->admin())->get('/dashboard')->assertSee('Lihat semua')->assertSee('sentiment=negative', false);
        $this->actingAs($this->manager())->get('/dashboard')->assertDontSee('Lihat semua');
    }

    public function test_model_accuracy_card(): void
    {
        $this->seedData();
        $make = fn (bool $active, float $accuracy) => ModelTraining::create([
            'model_key' => (string) \Str::uuid(), 'algorithm' => 'svm', 'train_ratio' => 80, 'ngram_max' => 1, 'balanced' => false, 'n_train' => 1, 'n_test' => 1, 'n_features' => 1,
            'accuracy' => $accuracy, 'precision' => 0.9, 'recall' => 0.9, 'f1' => 0.9, 'macro_f1' => 0.7, 'confusion_matrix' => [[1]], 'report' => [], 'class_counts' => [],
            'model_path' => 'x', 'is_active' => $active,
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/dashboard')->assertSee('belum ada model dilatih');

        $make(false, 0.81);
        $this->actingAs($admin)->get('/dashboard')->assertSee('81,0%')->assertSee('terakhir dilatih');

        $make(true, 0.93);
        $this->actingAs($admin)->get('/dashboard')->assertSee('93,0%')->assertDontSee('81,0%');
    }

    public function test_chart_payload_contains_distribution_rating_matrix_and_trend(): void
    {
        $this->seedData();

        $payload = $this->dashboardPayload($this->actingAs($this->manager())->get('/dashboard')->getContent());

        $this->assertSame(['positive' => 3, 'neutral' => 1, 'negative' => 2], $payload['distribution']);
        $this->assertSame(['positive' => 2, 'neutral' => 0, 'negative' => 0], $payload['byRating']['5']);
        $this->assertSame(['positive' => 0, 'neutral' => 0, 'negative' => 1], $payload['byRating']['1']);
        $this->assertSame('month', $payload['trend']['granularity']);
        $this->assertNotEmpty($payload['trend']['rows']);
    }

    public function test_updated_at_reflects_latest_data_change(): void
    {
        Carbon::setTestNow('2026-12-14 09:30:00');
        $this->seedData();
        Carbon::setTestNow('2026-12-15 16:45:00');
        Label::first()->update(['sentiment' => 'neutral']);

        $this->actingAs($this->admin())->get('/dashboard')->assertSee('Data diperbarui pada 15 Des 2026, 16.45 WIB');
        Carbon::setTestNow();
    }

    public function test_custom_select_renders_hidden_input_with_selected_value_and_options(): void
    {
        $this->seedData();
        $page = $this->actingAs($this->admin())->get('/dashboard?rating=3')->assertOk();

        $page->assertSee('<input type="hidden" name="rating" value="3"', false)
            ->assertSee('<input type="hidden" name="period" value="all"', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('Semua rating')->assertSee('Rentang tanggal')->assertSee('Antrean');
        $page->assertDontSee('<select', false);
    }
}
