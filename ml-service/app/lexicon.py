"""Pelabelan sentimen berbasis leksikon InSet (Indonesia Sentiment Lexicon).

Skor ulasan = jumlah bobot kata sentimen (-5..+5). Kata negasi ("tidak", "bukan", "belum",
"kurang", "tanpa", "jangan") membalik tanda kata sentimen yang muncul tepat setelahnya
(maksimal 2 kata ke depan), sehingga "tidak ramah" dihitung negatif.

Skor > 0 positif, skor < 0 negatif, skor = 0 netral.
"""
from pathlib import Path

from app.stemming import stem_words

_DIR = Path(__file__).resolve().parent.parent / "data" / "inset"
NEGATIONS = {"tidak", "bukan", "belum", "kurang", "tanpa", "jangan", "tak"}
NEGATION_WINDOW = 2

_lexicon: dict[str, int] = {}


def _read(name: str) -> dict[str, int]:
    path = _DIR / name
    words: dict[str, int] = {}
    if not path.exists():
        return words
    for line in path.read_text(encoding="utf-8").splitlines()[1:]:
        parts = line.split("\t")
        if len(parts) == 2:
            try:
                words[parts[0].strip().lower()] = int(float(parts[1]))
            except ValueError:
                continue
    return words


def _load() -> None:
    # Sekitar seribu kata tercantum di kedua file (kata bermakna ganda): bobotnya dijumlahkan.
    for name in ("positive.tsv", "negative.tsv"):
        for word, weight in _read(name).items():
            _lexicon[word] = _lexicon.get(word, 0) + weight

    # Penyesuaian domain ulasan rumah sakit (lihat data/inset/overrides.tsv): menggantikan bobot InSet.
    for word, weight in _read("overrides.tsv").items():
        _lexicon[word] = weight


def size() -> int:
    return len(_lexicon)


def _weights(tokens: list[str]) -> list[int | None]:
    """Bobot setiap token: cari bentuk aslinya dulu, lalu hasil stemming-nya."""
    unknown = [t for t in set(tokens) if t not in _lexicon]
    stems = stem_words(unknown) if unknown else {}
    result = []
    for token in tokens:
        weight = _lexicon.get(token)
        if weight is None:
            weight = _lexicon.get(stems.get(token, token))
        result.append(weight)
    return result


def score_tokens(tokens: list[str]) -> int:
    weights = _weights(tokens)
    total = 0
    negate_left = 0
    for token, weight in zip(tokens, weights):
        if token in NEGATIONS:
            negate_left = NEGATION_WINDOW
            continue
        if weight is not None:
            total += -weight if negate_left > 0 else weight
            negate_left = 0
        elif negate_left > 0:
            negate_left -= 1
    return total


def sentiment_for(score: int) -> str:
    return "positive" if score > 0 else "negative" if score < 0 else "neutral"


_load()
