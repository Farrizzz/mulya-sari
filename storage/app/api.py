from pathlib import Path

import pandas as pd
import xgboost as xgb
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

BASE_DIR = Path(__file__).resolve().parent
FEATURES = ["hari_dalam_minggu", "is_weekend", "lag_1_hari", "lag_7_hari"]
MODELS: dict[str, xgb.XGBRegressor] = {}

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
) -> dict[str, xgb.XGBRegressor]:
    resolved_dir = Path(models_dir) if models_dir is not None else BASE_DIR / "models"
    resolved_legacy = (
        Path(legacy_flour_path)
        if legacy_flour_path is not None
        else BASE_DIR / "xgboost_tepung.json"
    )

    loaded: dict[str, xgb.XGBRegressor] = {}
    if resolved_dir.is_dir():
        for model_file in sorted(resolved_dir.glob("xgboost_*.json")):
            code = model_file.stem.removeprefix("xgboost_")
            if not code:
                continue
            reg = xgb.XGBRegressor()
            reg.load_model(str(model_file))
            loaded[code] = reg

    if "BB-TPG" not in loaded and resolved_legacy.is_file():
        reg = xgb.XGBRegressor()
        reg.load_model(str(resolved_legacy))
        loaded["BB-TPG"] = reg

    return loaded


def configure_models(
    models_dir: Path | None = None,
    legacy_flour_path: Path | None = None,
) -> dict[str, xgb.XGBRegressor]:
    global MODELS
    MODELS = load_models(models_dir=models_dir, legacy_flour_path=legacy_flour_path)
    return MODELS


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
        model = MODELS.get(item.code)
        if model is None:
            predictions[item.code] = None
            continue

        frame = pd.DataFrame(
            [
                {
                    "hari_dalam_minggu": req.hari_dalam_minggu,
                    "is_weekend": is_weekend,
                    "lag_1_hari": item.lag_1_hari,
                    "lag_7_hari": item.lag_7_hari,
                }
            ]
        )[FEATURES]
        raw_pred = float(model.predict(frame)[0])
        predictions[item.code] = {"prediksi": max(0.0, raw_pred)}

    return {
        "status": "success",
        "hari_dalam_minggu": req.hari_dalam_minggu,
        "is_weekend": is_weekend,
        "predictions": predictions,
    }


@app.post("/predict/tepung")
def predict_stock(req: StockRequest) -> dict[str, object]:
    model = MODELS.get("BB-TPG")
    if model is None:
        raise HTTPException(status_code=503, detail="Model BB-TPG belum dimuat.")

    is_weekend = 1 if req.hari_dalam_minggu in (4, 5) else 0
    frame = pd.DataFrame(
        [
            {
                "hari_dalam_minggu": req.hari_dalam_minggu,
                "is_weekend": is_weekend,
                "lag_1_hari": req.lag_1_hari,
                "lag_7_hari": req.lag_7_hari,
            }
        ]
    )[FEATURES]
    prediksi = max(0.0, float(model.predict(frame)[0]))

    return {
        "status": "success",
        "prediksi_kg": prediksi,
        "pesan": f"Prediksi kebutuhan tepung: {prediksi:.2f} kg",
    }
