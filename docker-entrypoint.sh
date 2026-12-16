#!/usr/bin/env bash
set -e

LISTEN_PORT="${PORT:-10000}"

sed -i "s/^Listen .*/Listen ${LISTEN_PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${LISTEN_PORT}>/" /etc/apache2/sites-available/000-default.conf

echo "[entrypoint] Menyalakan layanan AI FastAPI (XGBoost) di 127.0.0.1:8001..."
/opt/venv/bin/python -m uvicorn api:app \
    --app-dir /var/www/html/storage/app \
    --host 127.0.0.1 \
    --port 8001 \
    --workers 1 &
UVICORN_PID=$!

/opt/venv/bin/python - <<'PY'
import sys, time, urllib.request

for _ in range(30):
    try:
        with urllib.request.urlopen("http://127.0.0.1:8001/health", timeout=1) as resp:
            print("[entrypoint] FastAPI siap:", resp.read().decode("utf-8"))
            sys.exit(0)
    except Exception:
        time.sleep(0.5)

print("[entrypoint] PERINGATAN: FastAPI belum merespons dalam 15 detik.", file=sys.stderr)
PY

if [ -z "${APP_KEY:-}" ]; then
    echo "[entrypoint] PERINGATAN: APP_KEY belum diatur di Environment Variables!"
fi

echo "[entrypoint] Menyiapkan cache konfigurasi dan tampilan Laravel..."
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

echo "[entrypoint] Menjalankan migrasi database PostgreSQL..."
php artisan migrate --force --no-interaction

if [ "${AUTO_SEED_DEMO:-false}" = "true" ]; then
    echo "[entrypoint] AUTO_SEED_DEMO=true -> Menyinkronkan data simulasi Mulia Sari hingga H-1..."
    php artisan db:seed --class=HistoricalProductionSeeder --force --no-interaction
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

echo "[entrypoint] Menyalakan Apache Web Server pada port ${LISTEN_PORT}..."
exec apache2-foreground
