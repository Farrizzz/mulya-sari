from fastapi import FastAPI
from pydantic import BaseModel
import xgboost as xgb
import pandas as pd

# Inisialisasi aplikasi API
app = FastAPI(title="Mulia Sari ML Engine")

# Muat model yang sudah dilatih tadi
model = xgb.XGBRegressor()
model.load_model('xgboost_tepung.json')

# Definisi format data yang akan diterima dari Laravel
class StockRequest(BaseModel):
    hari_dalam_minggu: int  # 0=Senin, 6=Minggu
    lag_1_hari: float       # Kebutuhan tepung kemarin (kg)
    lag_7_hari: float       # Kebutuhan tepung di hari yang sama minggu lalu (kg)

@app.post("/predict/tepung")
def predict_stock(req: StockRequest):
    # Otomatis deteksi apakah ini Jumat (4) atau Sabtu (5)
    is_weekend = 1 if req.hari_dalam_minggu in [4, 5] else 0
    
    # Bungkus data ke dalam struktur yang dikenali XGBoost
    data = pd.DataFrame([{
        'hari_dalam_minggu': req.hari_dalam_minggu,
        'is_weekend': is_weekend,
        'lag_1_hari': req.lag_1_hari,
        'lag_7_hari': req.lag_7_hari
    }])
    
    # Lakukan tembakan prediksi
    prediksi = model.predict(data)[0]
    
    # Kembalikan hasilnya ke Laravel dalam bentuk JSON
    return {
        "status": "success",
        "prediksi_kg": float(prediksi),
        "pesan": f"Prediksi kebutuhan tepung: {prediksi:.2f} kg"
    }