from app import preprocessing as p
from app import stemming


def test_cleaning_removes_urls_mentions_emoji_digits_and_punctuation():
    text = "Pelayanan 5 bintang!! https://x.co/abc @rsud #sehat 😀🙏 Dokter, perawat."
    assert p.cleaning(p.case_folding(text)) == "pelayanan bintang dokter perawat"


def test_cleaning_collapses_only_three_or_more_repeated_letters():
    assert p.cleaning("baguuus sekaliii") == "bagus sekali"
    assert p.cleaning("banget lemooot") == "banget lemot"   # "ee" pada banget dan "oo" tetap utuh
    assert p.cleaning("kaa") == "kaa"


def test_cleaning_handles_empty_and_symbol_only_text():
    assert p.cleaning("") == ""
    assert p.cleaning("😀😀 123 !!! ???") == ""


def test_normalization_maps_tokens_and_allows_multiword_replacement():
    mapping = {"bgt": "banget", "makasih": "terima kasih"}
    assert p.normalization("pelayanan bgt makasih", mapping) == "pelayanan banget terima kasih"
    assert p.normalization("tidak ada di kamus", mapping) == "tidak ada di kamus"


def test_stopword_removal_drops_stopwords_and_single_letters_but_keeps_negation():
    tokens = ["saya", "tidak", "puas", "dengan", "x", "pelayanan"]
    assert p.stopword_removal(tokens, {"saya", "dengan"}) == ["tidak", "puas", "pelayanan"]


def test_pipeline_returns_every_stage_in_order():
    out = p.run_pipeline_batch(["Pelayanannya GAK ramah bgt!"], {"gak": "tidak", "bgt": "banget"}, {"nya"})[0]

    assert out["case_folding"] == "pelayanannya gak ramah bgt!"
    assert out["cleaning"] == "pelayanannya gak ramah bgt"
    assert out["normalization"] == "pelayanannya tidak ramah banget"
    assert out["tokenizing"] == ["pelayanannya", "tidak", "ramah", "banget"]
    assert out["stopword_removal"] == ["pelayanannya", "tidak", "ramah", "banget"]
    assert out["stemming"] == ["layan", "tidak", "ramah", "banget"]


def test_pipeline_batch_keeps_order_and_handles_empty_results():
    out = p.run_pipeline_batch(["Dokter ramah", "😀 123", ""], {}, set())

    assert [o["stemming"] for o in out] == [["dokter", "ramah"], [], []]
    assert out[1]["tokenizing"] == [] and out[2]["cleaning"] == ""


def test_negation_survives_the_whole_pipeline_when_not_a_stopword():
    out = p.run_pipeline_batch(["Tidak puas, belum diperiksa, kurang ramah"], {}, {"yang", "dan"})[0]

    assert {"tidak", "belum", "kurang"} <= set(out["stemming"])


def test_stemming_results_are_cached_and_persisted_to_disk(tmp_path):
    word = "kelengkapannya"
    stemming._cache.pop(word, None)

    first = stemming.stem_words([word, word])

    assert first == {word: stemming._cache[word]}
    assert (tmp_path / "stem_cache.json").exists()
    assert word in (tmp_path / "stem_cache.json").read_text(encoding="utf-8")

    # Pemanggilan berikutnya memakai cache: stemmer tidak dipanggil lagi.
    stemming._stemmer = None
    assert stemming.stem_words([word]) == first
    assert stemming._stemmer is None


def test_parallel_stemming_matches_sequential_results(monkeypatch):
    words = ["pembersihannya", "kenyamanannya", "pelayanannya", "keramahannya", "penanganannya", "pemeriksaannya"]
    for w in words:
        stemming._cache.pop(w, None)
    expected = dict(stemming._stem_chunk(words))
    for w in words:
        stemming._cache.pop(w, None)

    monkeypatch.setattr(stemming, "PARALLEL_THRESHOLD", 2)
    monkeypatch.setattr(stemming, "MAX_WORKERS", 2)

    assert stemming.stem_words(words) == expected
