import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
from xgboost import XGBRegressor
from sklearn.metrics import mean_absolute_error, mean_squared_error

# 1. Load Data
# Pastikan nama kolom di CSV adalah 'tanggal' dan 'total_terpakai'
df = pd.read_csv('pemakaian_tepung.csv')
df['tanggal'] = pd.to_datetime(df['tanggal'])
df = df.sort_values('tanggal').reset_index(drop=True)

# 2. Feature Engineering (Ini Kunci Utamanya!)
# XGBoost butuh angka, bukan format tanggal. Kita bongkar tanggalnya:
df['hari_dalam_minggu'] = df['tanggal'].dt.day_of_week # Senin=0, Minggu=6
# Tandai hari Jumat (4) dan Sabtu (5) sebagai weekend/hari sibuk
df['is_weekend'] = df['hari_dalam_minggu'].isin([4, 5]).astype(int) 

# Lag Feature: Pemakaian hari ini biasanya bergantung pada pemakaian kemarin
df['lag_1_hari'] = df['total_terpakai'].shift(1)
df['lag_7_hari'] = df['total_terpakai'].shift(7) # Pola minggu lalu

# Buang baris pertama yang kosong gara-gara shift/lag
df = df.dropna().reset_index(drop=True)

# 3. Split Data (Train & Test)
# Dari 90 hari, kita pakai 75 hari awal untuk belajar, 15 hari akhir untuk ujian
train_size = len(df) - 15
train = df.iloc[:train_size]
test = df.iloc[train_size:]

# Tentukan fitur (X) yang dipelajari dan target (y) yang ditebak
fitur = ['hari_dalam_minggu', 'is_weekend', 'lag_1_hari', 'lag_7_hari']
target = 'total_terpakai'

X_train, y_train = train[fitur], train[target]
X_test, y_test = test[fitur], test[target]

# 4. Training Model XGBoost
model = XGBRegressor(n_estimators=100, learning_rate=0.1, random_state=42)
model.fit(X_train, y_train)

# 5. Prediksi & Evaluasi
prediksi = model.predict(X_test)

mae = mean_absolute_error(y_test, prediksi)
rmse = np.sqrt(mean_squared_error(y_test, prediksi))
print(f"Mean Absolute Error (MAE): {mae:.2f} kg")
print(f"Root Mean Square Error (RMSE): {rmse:.2f} kg")

# 6. Visualisasi Hasil Ujian (Testing)
plt.figure(figsize=(12, 5))
plt.plot(test['tanggal'], y_test, label='Aktual (Kenyataan)', marker='o')
plt.plot(test['tanggal'], prediksi, label='Prediksi XGBoost', marker='x', linestyle='--')
plt.title('Prediksi Pemakaian Tepung (15 Hari Terakhir)')
plt.legend()
plt.grid(True)
plt.show()

# 7. Lihat Fitur Paling Berpengaruh (Bonus untuk Dosen!)
feat_importances = pd.Series(model.feature_importances_, index=fitur)
feat_importances.nlargest(4).plot(kind='barh', title='Feature Importance (Apa yang bikin model pintar?)')
plt.show()

model.save_model('xgboost_tepung.json')
print("Model berhasil disimpan sebagai xgboost_tepung.json!")