#!/usr/bin/env bash
# Membuat paket rilis ketan-<versi>.zip dari kode sumber. Butuh PHP 8.2 ke atas, Composer, dan zip.
set -euo pipefail
cd "$(dirname "$0")"
VERSI=$(sed -n "s/.*const VERSI = '\([0-9.]*\)'.*/\1/p" web/app/Config/Versi.php)
[ -n "$VERSI" ] || { echo "Versi tidak terbaca"; exit 1; }
php -d error_reporting=8191 buat-sql.php | diff -q - basis-data.sql >/dev/null || { echo "basis-data.sql tidak sama dengan migrasi. Jalankan: php buat-sql.php > basis-data.sql"; exit 1; }
K=$(mktemp -d); trap 'rm -rf "$K"' EXIT
mkdir "$K/ketan"
(cd web && cp -r .htaccess app public writable composer.json composer.lock spark preload.php env-contoh.txt "$K/ketan/")
find "$K/ketan/writable" -type f ! -name index.html ! -name .htaccess -delete
cp basis-data.sql web/app/Lokal/jalankan-ketan-hp.bat lokal/jalankan-ketan.bat lokal/env-lokal.txt "$K/ketan/" && cp README.md "$K/ketan/PANDUAN.txt"
composer install -q --no-dev --optimize-autoloader --no-interaction -d "$K/ketan"
rm -f "ketan-$VERSI.zip" && (cd "$K" && zip -qr - ketan) > "ketan-$VERSI.zip"
echo "ketan-$VERSI.zip"
