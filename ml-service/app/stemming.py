"""Stemming Sastrawi yang cepat: cache permanen di disk + stemming paralel untuk kata baru.

Sastrawi sangat lambat untuk kata yang belum pernah dilihat (puluhan milidetik per kata), tetapi
kosakata ulasan terbatas dan berulang. Karena itu:
  * hasil stemming disimpan di data/stem_cache.json dan dimuat saat layanan menyala, sehingga
    kata yang pernah diproses tidak pernah di-stem ulang (juga setelah layanan di-restart);
  * kata baru dalam jumlah banyak di-stem paralel di beberapa proses.
"""
import json
import os
import tempfile
from concurrent.futures import ProcessPoolExecutor
from pathlib import Path

from Sastrawi.Stemmer.StemmerFactory import StemmerFactory

CACHE_PATH = Path(__file__).resolve().parent.parent / "data" / "stem_cache.json"
PARALLEL_THRESHOLD = 40  # di bawah ini lebih cepat stem berurutan daripada menyalakan proses baru
MAX_WORKERS = max(1, min(os.cpu_count() or 1, 8))

_cache: dict[str, str] = {}
_stemmer = None


def _load_cache() -> None:
    if CACHE_PATH.exists():
        _cache.update(json.loads(CACHE_PATH.read_text(encoding="utf-8")))


def _save_cache() -> None:
    CACHE_PATH.parent.mkdir(parents=True, exist_ok=True)
    # Tulis ke file sementara lalu ganti, supaya cache tidak rusak bila proses terhenti di tengah.
    fd, tmp = tempfile.mkstemp(dir=CACHE_PATH.parent, suffix=".tmp")
    with os.fdopen(fd, "w", encoding="utf-8") as handle:
        json.dump(_cache, handle, ensure_ascii=False, sort_keys=True)
    os.replace(tmp, CACHE_PATH)


def _get_stemmer():
    global _stemmer
    if _stemmer is None:
        _stemmer = StemmerFactory().create_stemmer()
    return _stemmer


def _stem_chunk(words: list[str]) -> list[tuple[str, str]]:
    stemmer = _get_stemmer()  # satu stemmer per proses pekerja
    return [(w, stemmer.stem(w)) for w in words]


def stem_words(words) -> dict[str, str]:
    """Kembalikan {kata: hasil stem} untuk semua kata, memakai cache bila ada."""
    unique = set(words)
    missing = sorted(w for w in unique if w not in _cache)

    if missing:
        if len(missing) >= PARALLEL_THRESHOLD and MAX_WORKERS > 1:
            size = -(-len(missing) // (MAX_WORKERS * 4))
            chunks = [missing[i:i + size] for i in range(0, len(missing), size)]
            with ProcessPoolExecutor(max_workers=MAX_WORKERS) as pool:
                for pairs in pool.map(_stem_chunk, chunks):
                    _cache.update(pairs)
        else:
            _cache.update(_stem_chunk(missing))
        _save_cache()

    return {w: _cache[w] for w in unique}


_load_cache()
