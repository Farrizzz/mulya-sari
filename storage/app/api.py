from pathlib import Path

import numpy as np
import xgboost as xgb
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

BASE_DIR = Path(__file__).resolve().parent
FEATURES = ["hari_dalam_minggu", "is_weekend", "lag_1_hari", "lag_7_hari"]
MODELS: dict[str, xgb.Booster] = {}

app = FastAPI(title="Mulia Sari ML Engine")


class StockRequest(BaseModel):
    hari_dalam_minggu: int = Field(..., ge=0, le=6)
    lag_1_hari: float = Field(..., ge=0.0)
    lag_7_hari: float = Field(..., ge=0.0)


class MaterialLagItem(BaseModel):
    code: str
    lag_1_hari: float = Field(..., ge=0.0)
    lag_7_hari: float = Field(..., ge=0.0)


class BatchStockRequest(BaseModel):
    hari_dalam_minggu: int = Field(..., ge=0, le=6)
    items: list[MaterialLagItem]


def load_models(
    models_dir: Path | None = None,
    legacy_flour_path: Path | None = None,
) -> dict[str, xgb.Booster]:
    resolved_dir = Path(models_dir) if models_dir is not None else BASE_DIR / "models"
    resolved_legacy = (
        Path(legacy_flour_path)
        if legacy_flour_path is not None
        else BASE_DIR / "xgboost_tepung.json"
    )

    loaded: dict[str, xgb.Booster] = {}
    if resolved_dir.is_dir():
        for model_file in sorted(resolved_dir.glob("xgboost_*.json")):
            code = model_file.stem.removeprefix("xgboost_")
            if not code:
                continue
            booster = xgb.Booster()
            booster.load_model(str(model_file))
            loaded[code] = booster

    if "BB-TPG" not in loaded and resolved_legacy.is_file():
        booster = xgb.Booster()
        booster.load_model(str(resolved_legacy))
        loaded["BB-TPG"] = booster

    return loaded


def configure_models(
    models_dir: Path | None = None,
    legacy_flour_path: Path | None = None,
) -> dict[str, xgb.Booster]:
    global MODELS
    MODELS = load_models(models_dir=models_dir, legacy_flour_path=legacy_flour_path)
    return MODELS


def _predict_single(booster: xgb.Booster, hari_dalam_minggu: int, is_weekend: int, lag_1: float, lag_7: float) -> float:
    matrix = xgb.DMatrix(
        np.array([[hari_dalam_minggu, is_weekend, lag_1, lag_7]], dtype=np.float32),
        feature_names=FEATURES,
    )
    raw_pred = float(booster.predict(matrix)[0])
    return max(0.0, raw_pred)


configure_models()


@app.get("/health")
def health() -> dict[str, object]:
    return {
        "status": "ok",
        "loaded_models": sorted(MODELS.keys()),
    }


@app.post("/predict/bahan-utama")
def predict_materials(req: BatchStockRequest) -> dict[str, object]:
    is_weekend = 1 if req.hari_dalam_minggu in (4, 5) else 0
    predictions: dict[str, dict[str, float] | None] = {}

    for item in req.items:
        booster = MODELS.get(item.code)
        if booster is None:
            predictions[item.code] = None
            continue

        pred_val = _predict_single(
            booster,
            req.hari_dalam_minggu,
            is_weekend,
            item.lag_1_hari,
            item.lag_7_hari,
        )
        predictions[item.code] = {"prediksi": pred_val}

    return {
        "status": "success",
        "hari_dalam_minggu": req.hari_dalam_minggu,
        "is_weekend": is_weekend,
        "predictions": predictions,
    }


@app.post("/predict/tepung")
def predict_stock(req: StockRequest) -> dict[str, object]:
    booster = MODELS.get("BB-TPG")
    if booster is None:
        raise HTTPException(status_code=503, detail="Model BB-TPG belum dimuat.")

    is_weekend = 1 if req.hari_dalam_minggu in (4, 5) else 0
    prediksi = _predict_single(
        booster,
        req.hari_dalam_minggu,
        is_weekend,
        req.lag_1_hari,
        req.lag_7_hari,
    )

    return {
        "status": "success",
        "prediksi_kg": prediksi,
        "pesan": f"Prediksi kebutuhan tepung: {prediksi:.2f} kg",
    }
