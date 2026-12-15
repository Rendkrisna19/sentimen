import pytest

from app import lexicon


def test_inset_lexicon_and_domain_overrides_are_loaded():
    assert lexicon.size() > 9000
    assert lexicon._lexicon["bagus"] > 0 and lexicon._lexicon["kecewa"] < 0
    # kata netral di domain rumah sakit tidak boleh bernada
    for word in ("sakit", "ruang", "pelayanan", "pendaftaran", "dokter"):
        assert lexicon._lexicon[word] == 0, word


@pytest.mark.parametrize(
    ("tokens", "expected"),
    [
        (["layan", "ramah", "bagus"], "positive"),
        (["antri", "lama", "kecewa", "buruk"], "negative"),
        (["dokter", "perawat", "ruang"], "neutral"),
        ([], "neutral"),
    ],
)
def test_sentiment_from_tokens(tokens, expected):
    assert lexicon.sentiment_for(lexicon.score_tokens(tokens)) == expected


def test_negation_flips_the_next_sentiment_word():
    assert lexicon.score_tokens(["tidak", "ramah"]) == -lexicon.score_tokens(["ramah"])
    assert lexicon.score_tokens(["kurang", "bersih"]) < 0
    assert lexicon.score_tokens(["tidak", "lama"]) > 0          # "tidak lama" = cepat
    assert lexicon.score_tokens(["tanpa", "jelas"]) < 0


def test_negation_window_is_two_tokens_and_applies_once():
    ramah = lexicon.score_tokens(["ramah"])
    assert lexicon.score_tokens(["tidak", "pernah", "ramah"]) == -ramah          # satu kata di antaranya masih terjangkau
    assert lexicon.score_tokens(["tidak", "a", "b", "ramah"]) == ramah           # terlalu jauh
    assert lexicon.score_tokens(["tidak", "ramah", "bagus"]) == -ramah + lexicon.score_tokens(["bagus"])


def test_sentiment_thresholds():
    assert [lexicon.sentiment_for(s) for s in (3, 1, 0, -1, -9)] == ["positive", "positive", "neutral", "negative", "negative"]
