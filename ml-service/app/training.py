"""Pelatihan dan evaluasi model klasifikasi sentimen (TF-IDF + Naive Bayes / SVM).

Model disimpan dengan joblib di folder models/ dan nanti dipakai modul prediksi.
"""
from pathlib import Path

import joblib
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix, f1_score, precision_score, recall_score
from sklearn.model_selection import train_test_split
from sklearn.naive_bayes import MultinomialNB
from sklearn.pipeline import Pipeline
from sklearn.svm import LinearSVC
from sklearn.utils.class_weight import compute_sample_weight

MODELS_DIR = Path(__file__).resolve().parent.parent / "models"
CLASSES = ["negative", "neutral", "positive"]  # urutan tetap untuk confusion matrix
ALGORITHMS = {"naive_bayes", "svm"}
RANDOM_STATE = 42


class TrainingError(ValueError):
    """Data tidak memenuhi syarat untuk dilatih (pesan ditampilkan ke pengguna)."""


def model_path(model_key: str) -> Path:
    # model_key dibuat Laravel; tetap divalidasi agar tidak bisa keluar dari folder models.
    if not model_key.replace("-", "").replace("_", "").isalnum():
        raise TrainingError("Kunci model tidak valid.")
    return MODELS_DIR / f"{model_key}.joblib"


def delete_model(model_key: str) -> bool:
    path = model_path(model_key)
    if path.exists():
        path.unlink()
        return True
    return False


def _top_features(pipeline: Pipeline, classes: list[str], limit: int = 10) -> dict[str, list[str]]:
    vectorizer, clf = pipeline.named_steps["tfidf"], pipeline.named_steps["clf"]
    names = np.array(vectorizer.get_feature_names_out())

    if hasattr(clf, "feature_log_prob_"):  # Naive Bayes: kata yang paling khas untuk kelas tersebut
        scores = clf.feature_log_prob_ - clf.feature_log_prob_.mean(axis=0)
    else:  # SVM linear: bobot koefisien
        scores = clf.coef_ if len(clf.classes_) > 2 else np.vstack([-clf.coef_[0], clf.coef_[0]])

    return {
        label: names[np.argsort(scores[i])[::-1][:limit]].tolist()
        for i, label in enumerate(clf.classes_)
        if label in classes
    }


def train(items: list[dict], algorithm: str, test_size: float, ngram_max: int, balanced: bool, model_key: str) -> dict:
    if algorithm not in ALGORITHMS:
        raise TrainingError("Algoritma tidak dikenal.")

    texts = [i["text"] for i in items]
    labels = [i["label"] for i in items]
    counts = {c: labels.count(c) for c in CLASSES}
    present = [c for c, n in counts.items() if n > 0]

    if len(present) < 2:
        raise TrainingError("Data berlabel harus memuat minimal dua kelas sentimen berbeda.")
    smallest = min(counts[c] for c in present)
    if smallest < 5:
        raise TrainingError(f"Kelas dengan data paling sedikit hanya {smallest} ulasan. Minimal 5 ulasan per kelas agar pembagian data latih dan uji layak.")

    x_train, x_test, y_train, y_test = train_test_split(
        texts, labels, test_size=test_size, stratify=labels, random_state=RANDOM_STATE
    )

    vectorizer = TfidfVectorizer(ngram_range=(1, ngram_max), sublinear_tf=True)
    if algorithm == "naive_bayes":
        clf = MultinomialNB(alpha=1.0)
    else:
        clf = LinearSVC(C=1.0, class_weight="balanced" if balanced else None, random_state=RANDOM_STATE)
    pipeline = Pipeline([("tfidf", vectorizer), ("clf", clf)])

    fit_params = {}
    if algorithm == "naive_bayes" and balanced:
        fit_params["clf__sample_weight"] = compute_sample_weight("balanced", y_train)
    pipeline.fit(x_train, y_train, **fit_params)

    predicted = pipeline.predict(x_test)
    report = classification_report(y_test, predicted, labels=CLASSES, output_dict=True, zero_division=0)

    metrics = {
        "accuracy": accuracy_score(y_test, predicted),
        "precision": precision_score(y_test, predicted, average="weighted", zero_division=0),
        "recall": recall_score(y_test, predicted, average="weighted", zero_division=0),
        "f1": f1_score(y_test, predicted, average="weighted", zero_division=0),
        "macro_f1": f1_score(y_test, predicted, labels=present, average="macro", zero_division=0),
    }

    MODELS_DIR.mkdir(parents=True, exist_ok=True)
    joblib.dump({"pipeline": pipeline, "classes": list(pipeline.classes_), "algorithm": algorithm}, model_path(model_key), compress=3)

    return {
        "metrics": {k: round(float(v), 4) for k, v in metrics.items()},
        "confusion_matrix": confusion_matrix(y_test, predicted, labels=CLASSES).tolist(),
        "classes": CLASSES,
        "report": {c: {k: round(float(v), 4) for k, v in report[c].items()} for c in CLASSES},
        "n_train": len(x_train),
        "n_test": len(x_test),
        "class_counts": counts,
        "n_features": len(vectorizer.vocabulary_),
        "top_features": _top_features(pipeline, present),
    }
