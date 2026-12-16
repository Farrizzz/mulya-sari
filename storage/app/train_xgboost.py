import argparse
import json
import shutil
from pathlib import Path

import numpy as np
import pandas as pd
from sklearn.metrics import mean_absolute_error, mean_squared_error
from xgboost import XGBRegressor

BASE_DIR = Path(__file__).resolve().parent
FEATURES = ["hari_dalam_minggu", "is_weekend", "lag_1_hari", "lag_7_hari"]
TARGET = "total_terpakai"


def train_all_models(
    csv_path: Path | None = None,
    output_dir: Path | None = None,
    legacy_flour_model_path: Path | None = None,
    show_plot: bool = False,
) -> dict[str, dict]:
    resolved_csv = Path(csv_path) if csv_path is not None else BASE_DIR / "pemakaian_bahan_utama.csv"
    resolved_output = Path(output_dir) if output_dir is not None else BASE_DIR / "models"
    resolved_legacy = (
        Path(legacy_flour_model_path)
        if legacy_flour_model_path is not None
        else BASE_DIR / "xgboost_tepung.json"
    )

    if not resolved_csv.is_file():
        raise FileNotFoundError(
            f"Dataset multi-bahan belum ditemukan di {resolved_csv}. Jalankan 'php artisan export:ml-data' terlebih dahulu."
        )

    raw_df = pd.read_csv(resolved_csv)
    required_cols = {"kode_barang", "nama_barang", "satuan", "tanggal", "total_terpakai"}
    missing = required_cols - set(raw_df.columns)
    if missing:
        raise ValueError(f"Kolom CSV tidak lengkap, kurang: {sorted(missing)}")

    resolved_output.mkdir(parents=True, exist_ok=True)
    metrics_summary: dict[str, dict] = {}
    plot_payloads: list[tuple[str, str, pd.DataFrame, np.ndarray, XGBRegressor]] = []

    print("=" * 72)
    print(f"{'KODE':<10} {'BAHAN BAKU':<28} {'SATUAN':<8} {'MAE':>10} {'RMSE':>10}")
    print("-" * 72)

    for code, group in raw_df.groupby("kode_barang", sort=False):
        code_str = str(code).strip()
        name_str = str(group["nama_barang"].iloc[0]).strip()
        unit_str = str(group["satuan"].iloc[0]).strip()

        item_df = group[["tanggal", "total_terpakai"]].copy()
        item_df["tanggal"] = pd.to_datetime(item_df["tanggal"])
        item_df["total_terpakai"] = pd.to_numeric(item_df["total_terpakai"], errors="coerce").fillna(0.0)
        item_df = (
            item_df.groupby("tanggal", as_index=True)["total_terpakai"]
            .sum()
            .sort_index()
        )

        # Pastikan deret waktu harian kontinyu agar shift(1) = H-1 dan shift(7) = H-7 kalender.
        full_index = pd.date_range(item_df.index.min(), item_df.index.max(), freq="D")
        df_daily = item_df.reindex(full_index, fill_value=0.0).rename_axis("tanggal").reset_index()

        df_daily["hari_dalam_minggu"] = df_daily["tanggal"].dt.day_of_week
        df_daily["is_weekend"] = df_daily["hari_dalam_minggu"].isin([4, 5]).astype(int)
        df_daily["lag_1_hari"] = df_daily["total_terpakai"].shift(1)
        df_daily["lag_7_hari"] = df_daily["total_terpakai"].shift(7)
        df_daily = df_daily.dropna().reset_index(drop=True)

        if len(df_daily) < 10:
            print(f"[LEWATI] {code_str} ({name_str}) hanya memiliki {len(df_daily)} baris efektif (< 10 hari).")
            continue

        test_size = min(15, max(3, len(df_daily) // 5))
        train_size = len(df_daily) - test_size
        train_df = df_daily.iloc[:train_size]
        test_df = df_daily.iloc[train_size:]

        x_train, y_train = train_df[FEATURES], train_df[TARGET]
        x_test, y_test = test_df[FEATURES], test_df[TARGET]

        model = XGBRegressor(n_estimators=100, learning_rate=0.1, random_state=42)
        model.fit(x_train, y_train)

        predictions = np.maximum(0.0, model.predict(x_test))
        mae = float(mean_absolute_error(y_test, predictions))
        rmse = float(np.sqrt(mean_squared_error(y_test, predictions)))

        model_path = resolved_output / f"xgboost_{code_str}.json"
        model.save_model(str(model_path))

        if code_str == "BB-TPG":
            resolved_legacy.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(model_path, resolved_legacy)

        metrics_summary[code_str] = {
            "kode_barang": code_str,
            "nama_barang": name_str,
            "satuan": unit_str,
            "mae": round(mae, 4),
            "rmse": round(rmse, 4),
            "train_rows": int(train_size),
            "test_rows": int(test_size),
        }
        plot_payloads.append((f"{name_str} ({unit_str})", code_str, test_df, predictions, model))

        print(f"{code_str:<10} {name_str:<28} {unit_str:<8} {mae:>10.2f} {rmse:>10.2f}")

    print("=" * 72)

    metrics_file = resolved_output / "metrics.json"
    metrics_file.write_text(json.dumps(metrics_summary, indent=2, ensure_ascii=False), encoding="utf-8")
    print(f"Berhasil melatih {len(metrics_summary)} model di: {resolved_output}")

    if show_plot and plot_payloads:
        import matplotlib.pyplot as plt

        cols = 2
        rows = (len(plot_payloads) + 1) // 2
        fig, axes = plt.subplots(rows, cols, figsize=(14, 4 * rows))
        flat_axes = np.array(axes).reshape(-1)
        for idx, (label, _, test_df, preds, _) in enumerate(plot_payloads):
            ax = flat_axes[idx]
            ax.plot(test_df["tanggal"], test_df[TARGET], label="Aktual", marker="o")
            ax.plot(test_df["tanggal"], preds, label="Prediksi XGBoost", marker="x", linestyle="--")
            ax.set_title(label)
            ax.grid(True)
            ax.legend()
        for unused_idx in range(len(plot_payloads), len(flat_axes)):
            flat_axes[unused_idx].axis("off")
        fig.tight_layout()
        plt.show()

    return metrics_summary


def main() -> None:
    parser = argparse.ArgumentParser(description="Latih model XGBoost untuk 6 bahan utama Mulia Sari.")
    parser.add_argument("--csv", type=Path, default=None, help="Path ke pemakaian_bahan_utama.csv")
    parser.add_argument("--output-dir", type=Path, default=None, help="Folder output model JSON")
    parser.add_argument("--plot", action="store_true", help="Tampilkan grafik evaluasi matplotlib")
    args = parser.parse_args()

    train_all_models(csv_path=args.csv, output_dir=args.output_dir, show_plot=args.plot)


if __name__ == "__main__":
    main()
