import pytest
from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)

NORMALIZATION = {"bgt": "banget"}
STOPWORDS = ["yang", "dan"]


def test_health_reports_versions_and_lexicon():
    body = client.get("/health").json()

    assert body["status"] == "ok" and body["lexicon_words"] > 9000 and body["version"] and body["scikit_learn"]


def test_preprocess_endpoint():
    r = client.post("/preprocess", json={"items": [{"id": 7, "text": "Pelayanan bgt GAK ramah"}], "normalization": NORMALIZATION, "stopwords": STOPWORDS})

    assert r.status_code == 200
    result = r.json()["results"][0]
    assert result["id"] == 7 and result["normalization"] == "pelayanan banget gak ramah" and "layan" in result["stemming"]
    assert r.json()["seconds"] >= 0


def test_preprocess_validation():
    assert client.post("/preprocess", json={"items": [{"id": 1}]}).status_code == 422
    assert client.post("/preprocess", json={"items": [{"id": i, "text": "x"} for i in range(2001)]}).status_code == 422   # batas 2000


def test_lexicon_endpoint():
    r = client.post("/label/lexicon", json={"items": [{"id": 1, "tokens": ["ramah", "bagus"]}, {"id": 2, "tokens": ["tidak", "ramah"]}, {"id": 3, "tokens": ["dokter"]}]})

    assert [x["sentiment"] for x in r.json()["results"]] == ["positive", "negative", "neutral"]
    assert r.json()["results"][0]["score"] > 0


def test_train_predict_and_delete_flow(dataset):
    train = client.post("/train", json={"items": dataset, "algorithm": "svm", "test_size": 0.2, "ngram_max": 1, "balanced": False, "model_key": "flow"})
    assert train.status_code == 200 and train.json()["metrics"]["accuracy"] > 0.9 and train.json()["seconds"] >= 0

    predicted = client.post("/predict", json={"model_key": "flow", "items": [{"id": 1, "text": "buruk kecewa"}], "normalization": {}, "stopwords": []})
    assert predicted.status_code == 200 and predicted.json()["results"][0]["sentiment"] == "negative"

    assert client.delete("/models/flow").json() == {"deleted": True}
    assert client.delete("/models/flow").json() == {"deleted": False}
    assert client.post("/predict", json={"model_key": "flow", "items": [{"id": 1, "text": "x"}]}).status_code == 404


def test_training_errors_are_reported_with_a_readable_message(dataset):
    only_one_class = [i for i in dataset if i["label"] == "positive"]

    r = client.post("/train", json={"items": only_one_class, "algorithm": "svm", "test_size": 0.2, "model_key": "x"})

    assert r.status_code == 422 and "dua kelas" in r.json()["detail"]


@pytest.mark.parametrize("test_size", [0, 0.01, 0.6, 1, 5])
def test_test_size_must_be_reasonable(dataset, test_size):
    r = client.post("/train", json={"items": dataset, "algorithm": "svm", "test_size": test_size, "model_key": "x"})

    assert r.status_code == 422


def test_ngram_must_be_one_or_two(dataset):
    assert client.post("/train", json={"items": dataset, "algorithm": "svm", "test_size": 0.2, "ngram_max": 3, "model_key": "x"}).status_code == 422


@pytest.mark.parametrize("key", ["a.b", "a b", "a%2Fb"])
def test_invalid_model_keys_are_rejected(key):
    assert client.delete(f"/models/{key}").status_code in (404, 422)   # 404 bila tanda "/" membuat rute tidak cocok
    assert client.post("/predict", json={"model_key": key, "items": [{"id": 1, "text": "x"}]}).status_code in (404, 422)


def test_path_traversal_is_not_possible_through_the_url():
    assert client.delete("/models/..%2F..%2Fapp%2Fmain").status_code in (404, 422)
