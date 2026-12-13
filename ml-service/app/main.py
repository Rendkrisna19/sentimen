"""Layanan machine learning untuk Sistem Analisis Sentimen RSUD.

Dipanggil oleh aplikasi Laravel lewat HTTP:
  /preprocess    pra-pemrosesan teks (case folding sampai stemming)
  /label/lexicon pelabelan otomatis dengan leksikon InSet
  /train         pelatihan dan evaluasi model (TF-IDF + Naive Bayes / SVM)
  /predict       prediksi sentimen dengan model terlatih
  /models/{key}  hapus file model
"""
import time

import sklearn
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from app import lexicon, prediction, training
from app.preprocessing import run_pipeline_batch

app = FastAPI(title="Sentimen RSUD - ML Service", version="0.5.0")


class PreprocessItem(BaseModel):
    id: int | str
    text: str


class PreprocessRequest(BaseModel):
    items: list[PreprocessItem] = Field(max_length=2000)
    normalization: dict[str, str] = {}
    stopwords: list[str] = []


class LexiconItem(BaseModel):
    id: int
    tokens: list[str]


class LexiconRequest(BaseModel):
    items: list[LexiconItem] = Field(max_length=5000)


class TrainItem(BaseModel):
    text: str
    label: str


class TrainRequest(BaseModel):
    items: list[TrainItem]
    algorithm: str
    test_size: float = Field(gt=0.05, lt=0.6)
    ngram_max: int = Field(default=1, ge=1, le=2)
    balanced: bool = False
    model_key: str


class PredictRequest(BaseModel):
    model_key: str
    items: list[PreprocessItem] = Field(max_length=2000)
    normalization: dict[str, str] = {}
    stopwords: list[str] = []


@app.get("/health")
def health() -> dict:
    return {
        "status": "ok",
        "version": app.version,
        "scikit_learn": sklearn.__version__,
        "lexicon_words": lexicon.size(),
    }


@app.post("/preprocess")
def preprocess(request: PreprocessRequest) -> dict:
    started = time.perf_counter()

    outputs = run_pipeline_batch(
        [item.text for item in request.items], request.normalization, set(request.stopwords)
    )
    results = [{"id": item.id, **output} for item, output in zip(request.items, outputs)]

    return {"results": results, "seconds": round(time.perf_counter() - started, 3)}


@app.post("/label/lexicon")
def label_lexicon(request: LexiconRequest) -> dict:
    results = []
    for item in request.items:
        score = lexicon.score_tokens(item.tokens)
        results.append({"id": item.id, "score": score, "sentiment": lexicon.sentiment_for(score)})
    return {"results": results}


@app.post("/train")
def train(request: TrainRequest) -> dict:
    started = time.perf_counter()
    try:
        result = training.train(
            [item.model_dump() for item in request.items],
            request.algorithm,
            request.test_size,
            request.ngram_max,
            request.balanced,
            request.model_key,
        )
    except training.TrainingError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error

    result["seconds"] = round(time.perf_counter() - started, 2)
    return result


@app.delete("/models/{model_key}")
def delete_model(model_key: str) -> dict:
    try:
        return {"deleted": training.delete_model(model_key)}
    except training.TrainingError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error


@app.post("/predict")
def predict(request: PredictRequest) -> dict:
    started = time.perf_counter()
    try:
        results = prediction.predict(
            [item.model_dump() for item in request.items],
            request.normalization,
            set(request.stopwords),
            request.model_key,
        )
    except prediction.ModelNotFound as error:
        raise HTTPException(status_code=404, detail="Berkas model tidak ditemukan di layanan ML. Latih ulang model pada menu Pelatihan.") from error
    except training.TrainingError as error:
        raise HTTPException(status_code=422, detail=str(error)) from error

    return {"results": results, "seconds": round(time.perf_counter() - started, 3)}
