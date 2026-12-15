import pytest

from app import prediction, training


@pytest.fixture
def trained(dataset):
    def _train(algorithm, key):
        training.train(dataset, algorithm, 0.2, 1, False, key)
        return key

    return _train


@pytest.mark.parametrize("algorithm", ["naive_bayes", "svm"])
def test_predictions_have_valid_probabilities_and_sensible_labels(algorithm, trained):
    key = trained(algorithm, f"m-{algorithm}")
    items = [{"id": 1, "text": "bagus ramah puas"}, {"id": 2, "text": "buruk kecewa kotor"}, {"id": 3, "text": "biasa cukup standar"}]

    results = prediction.predict(items, {}, set(), key)

    assert [r["id"] for r in results] == [1, 2, 3]
    assert [r["sentiment"] for r in results] == ["positive", "negative", "neutral"]
    for r in results:
        assert set(r["probabilities"]) == {"negative", "neutral", "positive"}
        assert sum(r["probabilities"].values()) == pytest.approx(1.0, abs=0.01)
        assert r["confidence"] == max(r["probabilities"].values())
        assert 0 < r["confidence"] <= 1


def test_text_without_meaningful_words_is_marked_unpredictable(trained):
    key = trained("svm", "m")

    results = prediction.predict([{"id": "a", "text": "😀😀 123 !!!"}, {"id": "b", "text": "bagus"}, {"id": "c", "text": ""}], {}, set(), key)

    assert results[0]["sentiment"] is None and results[0]["probabilities"] is None and results[0]["confidence"] is None
    assert results[1]["sentiment"] == "positive"
    assert results[2]["sentiment"] is None


def test_dictionaries_sent_with_the_request_are_applied(trained):
    key = trained("naive_bayes", "m")

    # "bgs" dinormalisasi menjadi "bagus" lewat kamus yang dikirim bersama permintaan
    with_map = prediction.predict([{"id": 1, "text": "bgs ramah"}], {"bgs": "bagus"}, set(), key)[0]
    without = prediction.predict([{"id": 1, "text": "bgs ramah"}], {}, set(), key)[0]

    assert with_map["tokens"] == ["bagus", "ramah"]
    assert with_map["probabilities"]["positive"] >= without["probabilities"]["positive"]


def test_unknown_model_raises(dataset):
    with pytest.raises(prediction.ModelNotFound):
        prediction.predict([{"id": 1, "text": "bagus"}], {}, set(), "tidak-ada")


def test_model_is_reloaded_when_the_file_changes(dataset):
    training.train(dataset, "naive_bayes", 0.2, 1, False, "same")
    first = prediction.predict([{"id": 1, "text": "bagus"}], {}, set(), "same")[0]["sentiment"]

    flipped = [{"text": i["text"], "label": {"positive": "negative", "negative": "positive"}.get(i["label"], i["label"])} for i in dataset]
    path = training.model_path("same")
    old_mtime = path.stat().st_mtime
    training.train(flipped, "naive_bayes", 0.2, 1, False, "same")
    import os
    os.utime(path, (old_mtime + 5, old_mtime + 5))   # pastikan mtime berbeda pada filesystem beresolusi kasar

    assert first == "positive"
    assert prediction.predict([{"id": 1, "text": "bagus"}], {}, set(), "same")[0]["sentiment"] == "negative"
