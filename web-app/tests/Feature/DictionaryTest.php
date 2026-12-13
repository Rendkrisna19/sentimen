<?php

namespace Tests\Feature;

use App\Models\NormalizationEntry;
use App\Models\PreprocessedReview;
use App\Models\Review;
use App\Models\Stopword;
use App\Services\Dictionary\DictionaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DictionaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_manage_dictionary(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager)->get('/dictionary')->assertForbidden();
        $this->actingAs($manager)->post('/dictionary/stopwords', ['word' => 'sih'])->assertForbidden();
        $this->actingAs($manager)->get('/dictionary/normalization/export')->assertForbidden();

        $this->actingAs($this->admin())->get('/dictionary')->assertOk()->assertSee('Pengelolaan Kamus');
        $this->actingAs($this->admin())->get('/dictionary/lainnya')->assertNotFound();   // jenis kamus tidak dikenal
        $this->actingAs($this->admin())->post('/dictionary/lainnya', ['word' => 'x'])->assertNotFound();
    }

    public function test_add_normalization_rule_cleans_input_and_validates(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/dictionary/normalization', ['word' => '  BGT ', 'replacement' => 'Banget'])->assertRedirect('/dictionary?tab=normalization');
        $this->assertDatabaseHas('normalization_dict', ['word' => 'bgt', 'replacement' => 'banget']);

        $this->actingAs($admin)->post('/dictionary/normalization', ['word' => 'mksh', 'replacement' => 'terima  kasih'])->assertRedirect();
        $this->assertDatabaseHas('normalization_dict', ['word' => 'mksh', 'replacement' => 'terima kasih']);

        foreach ([
            [['word' => 'bgt', 'replacement' => 'sangat'], 'word'],          // duplikat
            [['word' => 'kata dua', 'replacement' => 'x'], 'word'],          // spasi pada kata tidak baku
            [['word' => 'bg7', 'replacement' => 'x'], 'word'],               // angka
            [['word' => 'ok!', 'replacement' => 'oke'], 'word'],             // tanda baca
            [['word' => 'sama', 'replacement' => 'sama'], 'replacement'],    // kata baku sama
            [['word' => 'abc', 'replacement' => 'a1'], 'replacement'],       // angka pada kata baku
            [['word' => 'abc', 'replacement' => ''], 'replacement'],
            [['word' => '', 'replacement' => 'x'], 'word'],
        ] as [$payload, $field]) {
            $this->actingAs($admin)->post('/dictionary/normalization', $payload)->assertSessionHasErrors($field);
        }

        $this->assertSame(2, NormalizationEntry::count());
    }

    public function test_stopword_rules_block_negations(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/dictionary/stopwords', ['word' => 'Sih'])->assertRedirect();
        $this->assertDatabaseHas('stopwords', ['word' => 'sih']);

        foreach (DictionaryService::NEGATIONS as $word) {
            $this->actingAs($admin)->post('/dictionary/stopwords', ['word' => $word])->assertSessionHasErrors('word');
        }
        $this->actingAs($admin)->post('/dictionary/stopwords', ['word' => 'sih'])->assertSessionHasErrors('word');
        $this->actingAs($admin)->post('/dictionary/stopwords', ['word' => 'dua kata'])->assertSessionHasErrors('word');

        $this->assertSame(['sih'], Stopword::pluck('word')->all());
    }

    public function test_bulk_add_normalization_parses_many_formats(): void
    {
        NormalizationEntry::create(['word' => 'bgt', 'replacement' => 'banget']);

        $text = "gk = tidak\nudh -> sudah\nmksh, terima kasih\nbgt = banget\nsalah format\nbg7 = x\nsama = sama\n\n";
        $response = $this->actingAs($this->admin())->post('/dictionary/normalization/bulk', ['bulk' => $text]);

        $response->assertRedirect('/dictionary?tab=normalization');
        $this->assertSame(['bgt' => 'banget', 'gk' => 'tidak', 'udh' => 'sudah', 'mksh' => 'terima kasih'], NormalizationEntry::orderBy('id')->pluck('replacement', 'word')->all());
        $this->assertStringContainsString('3 kata ditambahkan, 1 sudah ada, 3 baris tidak valid dilewati', session('toast')['message']);
    }

    public function test_bulk_add_stopwords_splits_on_whitespace_and_commas(): void
    {
        $response = $this->actingAs($this->admin())->post('/dictionary/stopwords/bulk', ['bulk' => "sih, kok  deh\nLAH tidak 123 sih"]);

        $this->assertEqualsCanonicalizing(['sih', 'kok', 'deh', 'lah'], Stopword::pluck('word')->all());
        $this->assertStringContainsString('4 kata ditambahkan', session('toast')['message']);
        $this->assertStringContainsString('2 baris tidak valid', session('toast')['message']);   // "tidak" (negasi) dan "123"
        $this->actingAs($this->admin())->post('/dictionary/stopwords/bulk', ['bulk' => ''])->assertSessionHasErrors('bulk');
    }

    public function test_update_and_delete(): void
    {
        $admin = $this->admin();
        $a = NormalizationEntry::create(['word' => 'bgt', 'replacement' => 'banget']);
        NormalizationEntry::create(['word' => 'gk', 'replacement' => 'tidak']);

        $this->actingAs($admin)->patchJson("/dictionary/normalization/{$a->id}", ['word' => 'BGT', 'replacement' => 'sangat'])
            ->assertOk()->assertJson(['word' => 'bgt', 'replacement' => 'sangat']);
        $this->assertSame('sangat', $a->fresh()->replacement);

        $this->actingAs($admin)->patchJson("/dictionary/normalization/{$a->id}", ['word' => 'gk', 'replacement' => 'x'])->assertStatus(422)->assertJsonValidationErrors('word');
        $this->actingAs($admin)->patchJson("/dictionary/normalization/{$a->id}", ['word' => 'bgt', 'replacement' => 'bgt'])->assertStatus(422)->assertJsonValidationErrors('replacement');
        $this->actingAs($admin)->patchJson('/dictionary/normalization/9999', ['word' => 'x', 'replacement' => 'y'])->assertNotFound();

        $s = Stopword::create(['word' => 'sih']);
        $this->actingAs($admin)->patchJson("/dictionary/stopwords/{$s->id}", ['word' => 'kok'])->assertOk()->assertJson(['word' => 'kok']);
        $this->actingAs($admin)->patchJson("/dictionary/stopwords/{$s->id}", ['word' => 'tidak'])->assertStatus(422);

        $this->actingAs($admin)->from('/dictionary')->delete("/dictionary/normalization/{$a->id}")->assertRedirect('/dictionary');
        $this->assertNull(NormalizationEntry::find($a->id));
    }

    public function test_index_lists_filters_and_paginates(): void
    {
        $admin = $this->admin();
        foreach (range(1, 25) as $i) {
            NormalizationEntry::create(['word' => 'kata'.chr(96 + ($i % 26 ?: 26)).str_repeat('x', $i), 'replacement' => 'baku']);
        }
        NormalizationEntry::create(['word' => 'unik', 'replacement' => 'istimewa']);
        Stopword::create(['word' => 'sih']);

        $page = $this->actingAs($admin)->get('/dictionary')->assertOk()->assertSee('Normalisasi')->assertSee('Stopword');
        $page->assertSee('26', false);
        $this->actingAs($admin)->get('/dictionary?q=istimewa')->assertSee('unik')->assertDontSee('katax');
        $this->actingAs($admin)->get('/dictionary?tab=stopwords')->assertSee('sih');
        $this->actingAs($admin)->get('/dictionary?page=2')->assertOk();
        $this->actingAs($admin)->get('/dictionary', ['X-Partial' => 'results'])->assertOk()->assertDontSee('<html', false)->assertSee('Kata tidak baku');
    }

    public function test_export_downloads_csv_with_bom(): void
    {
        NormalizationEntry::create(['word' => 'mksh', 'replacement' => 'terima kasih']);
        Stopword::create(['word' => 'sih']);
        $admin = $this->admin();

        $norm = $this->actingAs($admin)->get('/dictionary/normalization/export')->assertOk();
        $this->assertStringStartsWith("\xEF\xBB\xBFkata_tidak_baku,kata_baku", $norm->streamedContent());
        $this->assertStringContainsString('mksh,"terima kasih"', $norm->streamedContent());
        $this->assertStringContainsString('sih', $this->actingAs($admin)->get('/dictionary/stopwords/export')->streamedContent());
    }

    public function test_stale_flag_follows_dictionary_changes_after_preprocessing(): void
    {
        $service = app(DictionaryService::class);
        $admin = $this->admin();

        // Belum ada hasil preprocessing: tidak ada yang perlu diproses ulang.
        $service->markChanged();
        $this->assertFalse($service->isStale());

        Carbon::setTestNow('2026-12-14 10:00:00');
        $review = Review::create(['reviewer_name' => 'A', 'rating' => 5, 'review_text' => 'bagus']);
        PreprocessedReview::create(['review_id' => $review->id, 'case_folding' => 'x', 'cleaning' => 'x', 'normalization' => 'x', 'tokenizing' => ['x'], 'stopword_removal' => 'x', 'stemming' => 'x']);

        Carbon::setTestNow('2026-12-14 11:00:00');
        $this->actingAs($admin)->post('/dictionary/stopwords', ['word' => 'sih']);   // mengubah kamus setelah preprocessing

        $this->assertTrue($service->isStale());
        $this->actingAs($admin)->get('/dictionary')->assertSee('Kamus diubah setelah preprocessing terakhir');
        $this->actingAs($admin)->get('/preprocessing')->assertSee('Kamus normalisasi atau stopword diubah');

        Carbon::setTestNow('2026-12-14 12:00:00');
        PreprocessedReview::query()->update(['updated_at' => now()]);   // diproses ulang
        $this->assertFalse($service->isStale());
        $this->actingAs($admin)->get('/preprocessing')->assertDontSee('Kamus normalisasi atau stopword diubah');

        Carbon::setTestNow();
    }

    public function test_seeded_dictionary_has_no_negation_stopwords(): void
    {
        $this->seed(\Database\Seeders\DictionarySeeder::class);

        $this->assertSame([], Stopword::whereIn('word', DictionaryService::NEGATIONS)->pluck('word')->all());
    }
}
