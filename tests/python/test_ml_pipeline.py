import csv
import importlib
import sys
import tempfile
import unittest
from datetime import date, timedelta
from pathlib import Path

ROOT_DIR = Path(__file__).resolve().parents[2]
ML_DIR = ROOT_DIR / "storage" / "app"
if str(ML_DIR) not in sys.path:
    sys.path.insert(0, str(ML_DIR))


class MlPipelineTest(unittest.TestCase):
    def _write_synthetic_csv(self, csv_path: Path, days: int = 35) -> None:
        start = date(2026, 11, 1)
        materials = [
            ("BB-TPG", "Tepung terigu", "kg", 40.0, 58.0),
            ("BB-RGI", "Ragi", "gram", 500.0, 720.0),
            ("BB-MSS", "Cokelat Meses", "kg", 10.0, 15.0),
        ]
        with csv_path.open("w", newline="", encoding="utf-8") as handle:
            writer = csv.writer(handle)
            writer.writerow(["kode_barang", "nama_barang", "satuan", "tanggal", "total_terpakai"])
            for code, name, unit, weekday_val, weekend_val in materials:
                for offset in range(days):
                    current = start + timedelta(days=offset)
                    is_peak = current.weekday() in (4, 5)
                    val = weekend_val if is_peak else weekday_val
                    val += (offset % 3) * (0.5 if unit == "kg" else 5.0)
                    writer.writerow([code, name, unit, current.isoformat(), f"{val:.3f}"])

    def test_train_all_models_and_batch_fastapi_predictions(self) -> None:
        import train_xgboost

        self.assertTrue(
            hasattr(train_xgboost, "train_all_models"),
            "train_xgboost harus menyediakan fungsi train_all_models()",
        )

        with tempfile.TemporaryDirectory() as tmp:
            tmp_dir = Path(tmp)
            csv_path = tmp_dir / "pemakaian_bahan_utama.csv"
            models_dir = tmp_dir / "models"
            legacy_flour_path = tmp_dir / "xgboost_tepung.json"

            self._write_synthetic_csv(csv_path, days=35)

            metrics = train_xgboost.train_all_models(
                csv_path=csv_path,
                output_dir=models_dir,
                legacy_flour_model_path=legacy_flour_path,
                show_plot=False,
            )

            for code in ("BB-TPG", "BB-RGI", "BB-MSS"):
                self.assertTrue((models_dir / f"xgboost_{code}.json").is_file())
                self.assertIn(code, metrics)
                self.assertGreaterEqual(metrics[code]["mae"], 0.0)

            self.assertTrue((models_dir / "metrics.json").is_file())
            self.assertTrue(legacy_flour_path.is_file())

            import api

            importlib.reload(api)
            loaded = api.configure_models(models_dir=models_dir, legacy_flour_path=legacy_flour_path)
            self.assertEqual(set(loaded.keys()), {"BB-TPG", "BB-RGI", "BB-MSS"})

            health_res = api.health()
            self.assertEqual(health_res["status"], "ok")
            self.assertIn("BB-TPG", health_res["loaded_models"])

            friday_req = api.BatchStockRequest(
                hari_dalam_minggu=4,
                items=[
                    api.MaterialLagItem(code="BB-TPG", lag_1_hari=41.0, lag_7_hari=58.5),
                    api.MaterialLagItem(code="BB-RGI", lag_1_hari=510.0, lag_7_hari=725.0),
                    api.MaterialLagItem(code="BB-MSS", lag_1_hari=10.5, lag_7_hari=15.5),
                    api.MaterialLagItem(code="UNKNOWN-CODE", lag_1_hari=5.0, lag_7_hari=5.0),
                ],
            )
            friday_res = api.predict_materials(friday_req)

            self.assertEqual(friday_res["status"], "success")
            self.assertEqual(friday_res["is_weekend"], 1)
            self.assertIsNone(friday_res["predictions"]["UNKNOWN-CODE"])
            for code in ("BB-TPG", "BB-RGI", "BB-MSS"):
                self.assertIsNotNone(friday_res["predictions"][code])
                self.assertGreaterEqual(friday_res["predictions"][code]["prediksi"], 0.0)

            tuesday_req = api.BatchStockRequest(
                hari_dalam_minggu=1,
                items=[api.MaterialLagItem(code="BB-TPG", lag_1_hari=41.0, lag_7_hari=40.5)],
            )
            tuesday_res = api.predict_materials(tuesday_req)
            self.assertEqual(tuesday_res["is_weekend"], 0)
            self.assertGreater(
                friday_res["predictions"]["BB-TPG"]["prediksi"],
                tuesday_res["predictions"]["BB-TPG"]["prediksi"],
            )

            legacy_res = api.predict_stock(
                api.StockRequest(hari_dalam_minggu=4, lag_1_hari=41.0, lag_7_hari=58.5)
            )
            self.assertEqual(legacy_res["status"], "success")
            self.assertGreaterEqual(legacy_res["prediksi_kg"], 0.0)

    def test_api_loads_and_predicts_without_sklearn_or_pandas_at_runtime(self) -> None:
        import pandas as pd
        import train_xgboost
        import unittest.mock as mock
        import xgboost as xgb

        with tempfile.TemporaryDirectory() as tmp:
            tmp_dir = Path(tmp)
            csv_path = tmp_dir / "pemakaian_bahan_utama.csv"
            models_dir = tmp_dir / "models"
            legacy_flour_path = tmp_dir / "xgboost_tepung.json"

            self._write_synthetic_csv(csv_path, days=35)
            train_xgboost.train_all_models(
                csv_path=csv_path,
                output_dir=models_dir,
                legacy_flour_model_path=legacy_flour_path,
                show_plot=False,
            )

            # Hitung nilai referensi menggunakan XGBRegressor + DataFrame
            ref_reg = xgb.XGBRegressor()
            ref_reg.load_model(str(models_dir / "xgboost_BB-TPG.json"))
            ref_df = pd.DataFrame(
                [{"hari_dalam_minggu": 4, "is_weekend": 1, "lag_1_hari": 41.0, "lag_7_hari": 58.5}]
            )
            expected_pred = max(0.0, float(ref_reg.predict(ref_df)[0]))

            # Simulasikan container produksi tanpa scikit-learn dan tanpa pandas
            with mock.patch.dict(sys.modules, {"sklearn": None, "pandas": None}):
                with mock.patch("xgboost.sklearn.SKLEARN_INSTALLED", False):
                    import api

                    importlib.reload(api)
                    loaded = api.configure_models(
                        models_dir=models_dir,
                        legacy_flour_path=legacy_flour_path,
                    )
                    self.assertIn("BB-TPG", loaded)

                    res = api.predict_materials(
                        api.BatchStockRequest(
                            hari_dalam_minggu=4,
                            items=[api.MaterialLagItem(code="BB-TPG", lag_1_hari=41.0, lag_7_hari=58.5)],
                        )
                    )
                    actual_pred = res["predictions"]["BB-TPG"]["prediksi"]
                    self.assertAlmostEqual(expected_pred, actual_pred, places=5)


if __name__ == "__main__":
    unittest.main()
