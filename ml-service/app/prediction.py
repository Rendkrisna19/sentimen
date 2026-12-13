"""Prediksi sentimen dengan model yang sudah dilatih (lihat training.py).

Teks melewati pipeline preprocessing yang sama dengan saat pelatihan (kamus dikirim Laravel),
lalu hasil stemming-nya diklasifikasikan. Model dimuat dari disk satu kali dan disimpan di memori;
bila file model berubah (mis. dilatih ulang dengan kunci sama) otomatis dimuat ulang.
"""
import joblib
import numpy as np

from app.preprocessing import run_pipeline_batch
from app.training import CLASSES, model_path

_cache: dict[str, tuple[float, dict]] = {}


class ModelNotFound(FileNotFoundError):
    pass


def _load(model_key: str) -> dict:
    path = model_path(model_key)
    if not path.exists():
        raise ModelNotFound(model_key)

    mtime = path.stat().st_mtime
    cached = _cache.get(model_key)
    if cached is None or cached[0] != mtime:
        _cache[model_key] = (mtime, joblib.load(path))

    return _cache[model_key][1]


def _probabilities(pipeline, matrix_input: list[str]) -> np.ndarray:
    """Naive Bayes memberi probabilitas asli. SVM tidak, jadi skor keputusannya diubah dengan softmax
    (perkiraan tingkat keyakinan, bukan probabilitas terkalibrasi)."""
    if hasattr(pipeline, "predict_proba"):
        return pipeline.predict_proba(matrix_input)

    scores = pipeline.decision_function(matrix_input)
    if scores.ndim == 1:  # dua kelas: satu skor per baris
        scores = np.column_stack([-scores, scores])
    exp = np.exp(scores - scores.max(axis=1, keepdims=True))
    return exp / exp.sum(axis=1, keepdims=True)


def predict(items: list[dict], mapping: dict[str, str], stopwords: set[str], model_key: str) -> list[dict]:
    bundle = _load(model_key)
    pipeline, classes = bundle["pipeline"], list(bundle["classes"])

    processed = run_pipeline_batch([item["text"] for item in items], mapping, stopwords)
    texts = [" ".join(p["stemming"]) for p in processed]

    usable = [i for i, text in enumerate(texts) if text]
    probabilities = _probabilities(pipeline, [texts[i] for i in usable]) if usable else np.empty((0, len(classes)))
    by_index = dict(zip(usable, probabilities))

    results = []
    for index, item in enumerate(items):
        row = by_index.get(index)
        if row is None:  # tidak ada kata bermakna setelah preprocessing: tidak bisa diprediksi
            results.append({"id": item["id"], "sentiment": None, "confidence": None, "probabilities": None, "tokens": processed[index]["stemming"]})
            continue

        by_class = {c: 0.0 for c in CLASSES}
        by_class.update({cls: round(float(p), 4) for cls, p in zip(classes, row)})
        best = max(by_class, key=by_class.get)
        results.append({"id": item["id"], "sentiment": best, "confidence": by_class[best], "probabilities": by_class, "tokens": processed[index]["stemming"]})

    return results
