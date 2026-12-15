import json

import pytest

from app import training
from tests.conftest import make_dataset


@pytest.mark.parametrize("algorithm", ["naive_bayes", "svm"])
def test_training_returns_complete_evaluation_and_saves_the_model(algorithm, dataset, tmp_path):
    result = training.train(dataset, algorithm, 0.2, 1, False, "model-a")

    assert set(result["metrics"]) == {"accuracy", "precision", "recall", "f1", "macro_f1"}
    assert all(0 <= v <= 1 for v in result["metrics"].values())
    assert result["metrics"]["accuracy"] > 0.9                     # kosakata antarkelas terpisah jelas
    assert result["n_train"] + result["n_test"] == len(dataset)
    assert result["n_test"] == round(len(dataset) * 0.2)
    assert result["classes"] == ["negative", "neutral", "positive"]
    assert result["class_counts"] == {"negative": 30, "neutral": 30, "positive": 30}
    assert (tmp_path / "models" / "model-a.joblib").exists()
    json.dumps(result)                                            # seluruh hasil harus bisa dikirim sebagai JSON


def test_confusion_matrix_covers_the_test_set(dataset):
    result = training.train(dataset, "svm", 0.3, 1, False, "model-b")
    matrix = result["confusion_matrix"]

    assert len(matrix) == 3 and all(len(row) == 3 for row in matrix)
    assert sum(map(sum, matrix)) == result["n_test"]
    assert set(result["report"]) == {"negative", "neutral", "positive"}
    assert all(result["report"][c]["support"] > 0 for c in result["report"])


def test_training_is_reproducible(dataset):
    first = training.train(dataset, "naive_bayes", 0.2, 1, False, "r1")
    second = training.train(list(dataset), "naive_bayes", 0.2, 1, False, "r2")

    assert first["metrics"] == second["metrics"] and first["confusion_matrix"] == second["confusion_matrix"]


def test_bigrams_add_features_and_balanced_option_is_accepted(dataset):
    uni = training.train(dataset, "svm", 0.2, 1, False, "u")
    bi = training.train(dataset, "svm", 0.2, 2, False, "b")
    training.train(dataset, "naive_bayes", 0.2, 1, True, "nb-balanced")
    training.train(dataset, "svm", 0.2, 1, True, "svm-balanced")

    assert bi["n_features"] > uni["n_features"]


def test_top_features_are_class_specific(dataset):
    top = training.train(dataset, "naive_bayes", 0.2, 1, False, "t")["top_features"]

    assert {"bagus", "ramah", "puas"} & set(top["positive"])
    assert {"buruk", "kecewa", "kotor"} & set(top["negative"])


def test_training_rejects_unusable_data(dataset):
    with pytest.raises(training.TrainingError, match="Algoritma"):
        training.train(dataset, "random_forest", 0.2, 1, False, "x")

    only_positive = [i for i in dataset if i["label"] == "positive"]
    with pytest.raises(training.TrainingError, match="dua kelas"):
        training.train(only_positive, "svm", 0.2, 1, False, "x")

    tiny_class = [i for i in dataset if i["label"] != "neutral"] + [i for i in dataset if i["label"] == "neutral"][:3]
    with pytest.raises(training.TrainingError, match="Minimal 5"):
        training.train(tiny_class, "svm", 0.2, 1, False, "x")


@pytest.mark.parametrize("key", ["../evil", "a/b", "a\\b", "x.y", "", "a b"])
def test_model_key_cannot_escape_the_models_folder(key):
    with pytest.raises(training.TrainingError):
        training.model_path(key)
    with pytest.raises(training.TrainingError):
        training.delete_model(key)


def test_delete_model_removes_only_the_named_file(dataset, tmp_path):
    training.train(dataset, "svm", 0.2, 1, False, "keep")
    training.train(dataset, "svm", 0.2, 1, False, "drop")

    assert training.delete_model("drop") is True
    assert training.delete_model("drop") is False
    assert (tmp_path / "models" / "keep.joblib").exists() and not (tmp_path / "models" / "drop.joblib").exists()


def test_dataset_helper_is_balanced():
    assert len(make_dataset(5)) == 15
