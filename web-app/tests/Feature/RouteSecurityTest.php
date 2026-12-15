<?php

namespace Tests\Feature;

use App\Models\Aspect;
use App\Models\Label;
use App\Models\ModelTraining;
use App\Models\NormalizationEntry;
use App\Models\PredictionBatch;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Models\Stopword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Menelusuri SELURUH rute aplikasi (bukan daftar tetap), sehingga rute baru yang lupa diberi proteksi
 * langsung membuat tes ini gagal:
 *  - tamu tidak boleh mengakses rute apa pun selain yang memang publik;
 *  - Manajemen tidak boleh mengakses rute khusus Admin;
 *  - tidak ada halaman yang menghasilkan error server (5xx) untuk Admin maupun Manajemen.
 */
class RouteSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** Rute yang memang boleh diakses tanpa login (selain rute berbasis middleware guest). */
    private const PUBLIC_ROUTES = ['up', '/'];

    /** Rute yang butuh tautan bertanda tangan atau token, diuji di tes autentikasi bawaan Breeze. */
    private const SKIPPED = ['verification.verify', 'password.reset', 'password.store', 'password.confirm', 'verification.send', 'password.update', 'logout'];

    private array $fixtures;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['*' => Http::response(['status' => 'ok', 'version' => 'tes', 'online' => true, 'results' => []])]);
        $this->fixtures = $this->createFixtures();
    }

    /** @return array<string, mixed> */
    private function createFixtures(): array
    {
        $owner = $this->admin();
        $review = Review::create(['reviewer_name' => 'Ani', 'rating' => 2, 'review_text' => 'antrian lama', 'review_date' => '2026-06-01']);
        PreprocessedReview::create(['review_id' => $review->id, 'case_folding' => 'x', 'cleaning' => 'x', 'normalization' => 'antrian lama', 'tokenizing' => ['antrian'], 'stopword_removal' => 'antrian lama', 'stemming' => 'antri lama']);
        Label::create(['review_id' => $review->id, 'sentiment' => 'negative', 'source' => 'manual']);
        $aspect = Aspect::create(['name' => 'Antrean', 'keywords' => ['antri']]);
        $aspect->reviews()->attach($review->id);

        return [
            'review' => $review->id,
            'aspect' => $aspect->id,
            'model' => ModelTraining::create([
                'model_key' => (string) \Str::uuid(), 'algorithm' => 'svm', 'train_ratio' => 80, 'ngram_max' => 1, 'balanced' => false, 'n_train' => 1, 'n_test' => 1, 'n_features' => 1,
                'accuracy' => 0.9, 'precision' => 0.9, 'recall' => 0.9, 'f1' => 0.9, 'macro_f1' => 0.7, 'confusion_matrix' => [[1, 0, 0], [0, 1, 0], [0, 0, 1]], 'report' => [], 'class_counts' => [], 'model_path' => 'x', 'is_active' => true,
            ])->id,
            'batch' => PredictionBatch::create(['user_id' => $owner->id, 'name' => 'uji.csv', 'total' => 0])->id,
            'user' => User::factory()->create()->id,
            'id' => NormalizationEntry::create(['word' => 'bgt', 'replacement' => 'banget'])->id,
            'type' => 'normalization',
            'format' => 'csv',
            // pemilik batch harus Admin agar halaman batch bisa dibuka Admin; Manajemen diuji sebagai pengguna lain (404 wajar)
        ] + ['stop' => Stopword::create(['word' => 'sih'])->id];
    }

    /** @return list<array{route: LaravelRoute, method: string, url: ?string, roles: ?string, unresolved: list<string>}> */
    private function routes(): array
    {
        $found = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $name = $route->getName();
            $middleware = $route->gatherMiddleware();

            if (in_array($name, self::SKIPPED, true) || in_array($route->uri(), self::PUBLIC_ROUTES, true)
                || in_array('guest', $middleware, true) || str_starts_with($route->uri(), 'storage/') || str_starts_with($route->uri(), '_')) {
                continue;
            }

            $roles = collect($middleware)->first(fn ($m) => is_string($m) && str_starts_with($m, 'role:'));
            $url = '/'.$route->uri();
            $unresolved = [];
            foreach ($route->parameterNames() as $param) {
                if (! array_key_exists($param, $this->fixtures)) {
                    $unresolved[] = $param;

                    continue;
                }
                $url = str_replace(['{'.$param.'}', '{'.$param.'?}'], (string) $this->fixtures[$param], $url);
            }

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $found[] = compact('route', 'method', 'url', 'roles', 'unresolved');
            }
        }

        return $found;
    }

    public function test_every_route_can_be_resolved_with_the_fixtures(): void
    {
        $unresolved = collect($this->routes())->filter(fn ($r) => $r['unresolved'])
            ->map(fn ($r) => $r['route']->uri().' -> '.implode(',', $r['unresolved']))->unique()->values()->all();

        $this->assertSame([], $unresolved, 'ada rute dengan parameter baru: tambahkan ke createFixtures()');
        $this->assertGreaterThan(60, count($this->routes()), 'daftar rute seharusnya mencakup seluruh aplikasi');
    }

    public function test_guests_cannot_reach_any_protected_route(): void
    {
        $leaks = [];

        foreach ($this->routes() as ['method' => $method, 'url' => $url, 'route' => $route]) {
            $response = $this->call($method, $url);
            $location = $response->headers->get('Location');

            $ok = $response->isRedirection() && str_contains((string) $location, '/login');
            $ok = $ok || in_array($response->getStatusCode(), [401, 403, 419], true);

            if (! $ok) {
                $leaks[] = "$method $url ({$route->getName()}) -> {$response->getStatusCode()}";
            }
        }

        $this->assertSame([], $leaks, "rute tanpa proteksi login:\n".implode("\n", $leaks));
    }

    public function test_management_is_blocked_from_every_admin_only_route(): void
    {
        $manager = $this->manager();
        $leaks = [];
        $adminOnly = 0;

        foreach ($this->routes() as ['method' => $method, 'url' => $url, 'route' => $route, 'roles' => $roles]) {
            if ($roles !== 'role:admin') {
                continue;
            }
            $adminOnly++;

            $status = $this->actingAs($manager)->call($method, $url)->getStatusCode();
            if ($status !== 403) {
                $leaks[] = "$method $url ({$route->getName()}) -> $status";
            }
        }

        $this->assertGreaterThan(40, $adminOnly, 'seharusnya banyak rute khusus Admin');
        $this->assertSame([], $leaks, "rute khusus Admin yang bisa dibuka Manajemen:\n".implode("\n", $leaks));
    }

    public function test_every_page_loads_without_server_errors_for_each_role(): void
    {
        $failures = [];
        $checked = 0;

        foreach (['admin' => $this->admin(), 'manajemen' => $this->manager()] as $role => $user) {
            foreach ($this->routes() as ['method' => $method, 'url' => $url, 'route' => $route, 'roles' => $roles]) {
                // Hanya halaman (GET): rute tulis menghapus atau mengubah data dan diuji di tes fitur masing-masing.
                if ($method !== 'GET') {
                    continue;
                }

                $allowed = $roles !== 'role:admin' || $role === 'admin';
                $status = $this->actingAs($user)->get($url)->getStatusCode();
                $checked++;

                $expected = $allowed ? [200, 302] : [403];
                // Halaman batch hanya milik pembuatnya (atau Admin): pengguna lain wajar mendapat 404.
                if ($route->getName() === 'prediction.batch' || $route->getName() === 'prediction.download') {
                    $expected[] = 404;
                }

                if (! in_array($status, $expected, true)) {
                    $failures[] = "[$role] GET $url ({$route->getName()}) -> $status";
                }
            }
        }

        $this->assertGreaterThan(40, $checked);
        $this->assertSame([], $failures, "halaman bermasalah:\n".implode("\n", $failures));
    }

    public function test_authenticated_users_are_redirected_away_from_guest_pages(): void
    {
        $user = $this->admin();

        foreach (['/login', '/forgot-password'] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect();
        }
        $this->actingAs($user)->get('/register')->assertNotFound();
    }

    public function test_only_the_health_check_is_public(): void
    {
        $public = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => ! in_array('auth', $r->gatherMiddleware(), true) && ! in_array('guest', $r->gatherMiddleware(), true)
                && ! in_array($r->getName(), ['verification.verify'], true) && ! str_starts_with($r->uri(), 'storage/'))
            ->map(fn ($r) => $r->uri())->values()->all();

        $this->assertSame(['up', '/'], $public, 'rute lain yang tidak memakai auth atau guest: '.implode(', ', $public));
    }

    public function test_the_public_root_only_redirects_to_a_protected_page(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/up')->assertOk();   // health check bawaan Laravel tidak membocorkan data
    }

    public function test_sensitive_files_are_not_served_from_public(): void
    {
        foreach (['.env', 'composer.json', 'artisan', 'storage/logs/laravel.log'] as $path) {
            $this->assertFileDoesNotExist(public_path($path));
        }
    }
}
