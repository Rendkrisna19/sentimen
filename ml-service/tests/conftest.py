import pathlib
import sys

import pytest

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent.parent))

from app import prediction, stemming, training  # noqa: E402


@pytest.fixture(autouse=True)
def isolated_state(tmp_path, monkeypatch):
    """Tes tidak boleh menyentuh cache stemming atau folder model yang sungguhan."""
    monkeypatch.setattr(stemming, "CACHE_PATH", tmp_path / "stem_cache.json")
    monkeypatch.setattr(stemming, "_cache", dict(stemming._cache))   # salinan cache nyata agar tes tetap cepat
    monkeypatch.setattr(training, "MODELS_DIR", tmp_path / "models")
    monkeypatch.setattr(prediction, "_cache", {})


# Data latih sintetis: tiap kelas punya kosakata khas, ditambah satu kata bersama.
POSITIVE = ["bagus", "ramah", "puas", "cepat", "bersih", "nyaman", "baik", "mantap"]
NEGATIVE = ["buruk", "lambat", "kecewa", "kotor", "judes", "mahal", "lama", "bau"]
NEUTRAL = ["biasa", "cukup", "standar", "lumayan", "umum", "sedang", "normal", "sekian"]


def make_dataset(per_class: int = 30) -> list[dict]:
    import random

    rng = random.Random(7)
    items = []
    for label, words in (("positive", POSITIVE), ("neutral", NEUTRAL), ("negative", NEGATIVE)):
        for _ in range(per_class):
            items.append({"text": " ".join(rng.sample(words, 3)) + " layan", "label": label})
    rng.shuffle(items)
    return items


@pytest.fixture
def dataset():
    return make_dataset()
