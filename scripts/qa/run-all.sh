#!/usr/bin/env bash
# Jalankan ulang seluruh alur manual (reset data uji, screenshot baru) lalu susun PDF per modul.
# Contoh bila Nginx SIFAK berjalan di port lain: SIFAK_PORT=8443 ./scripts/qa/run-all.sh
set -u
cd "$(dirname "$0")/../.."
tinker() { docker compose exec -T php php artisan tinker --execute="require \"storage/app/$1\";" | tail -1; }
docker compose exec -T php php artisan db:seed --class=QaDemoSeeder --force | tail -1
for m in ${MODULES:-mt m1 m2 m3 m4 m5 m6 m7}; do
  case $m in m1) tinker qa_reset_m1.php ;; m3) tinker qa_reset_m3.php ;; m4) tinker qa_reset_m4.php ;; esac
  node scripts/qa/$m.cjs 2>&1 | grep -E "saved|registration|FATAL|Error:"
  sleep 65   # batas login Filament: 5 kali/menit per IP
done
node scripts/qa/login-pages.cjs
[ -n "${SKIP_PDF:-}" ] || node scripts/qa/build-pdf.cjs
