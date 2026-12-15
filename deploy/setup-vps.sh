#!/usr/bin/env bash
# =============================================================================
# setup-vps.sh - Pemasangan otomatis KolegaOps di VPS Ubuntu
# Nginx + PHP-FPM + PostgreSQL, untuk domain kolegaops.my.id
#
# Jalankan di VPS (bukan di laptop) sebagai pengguna dengan akses sudo:
#   sudo bash deploy/setup-vps.sh
#
# Script ini idempoten: aman dijalankan ulang. Langkah DNS dan SSL tetap
# dilakukan manual (lihat DEPLOY.md), karena butuh verifikasi domain.
# =============================================================================
set -euo pipefail

APP_DIR="/var/www/kolegaops"
REPO_URL="https://github.com/faradizalovy/kolegaOps.git"
PHP_VER="8.3"
DB_NAME="kolegaops_db"
DB_USER="kolegaops"

echo "==> 1/6 Memasang paket (nginx, php, postgresql, git)"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y nginx postgresql "php${PHP_VER}-fpm" "php${PHP_VER}-pgsql" "php${PHP_VER}-cli" git

echo "==> 2/6 Menyiapkan kode aplikasi di ${APP_DIR}"
if [ -d "${APP_DIR}/.git" ]; then
  git -C "${APP_DIR}" pull --ff-only || true
else
  git clone "${REPO_URL}" "${APP_DIR}"
fi

echo "==> 3/6 Menyiapkan database PostgreSQL"
# Buat user & database bila belum ada (tidak menimpa data yang sudah ada)
sudo -u postgres psql -tc "SELECT 1 FROM pg_roles WHERE rolname='${DB_USER}'" | grep -q 1 || {
  echo "    Membuat user '${DB_USER}'. Masukkan kata sandi database saat diminta."
  read -r -s -p "    Kata sandi untuk ${DB_USER}: " DB_PASS; echo
  sudo -u postgres psql -c "CREATE USER ${DB_USER} WITH PASSWORD '${DB_PASS}';"
  sudo -u postgres psql -c "CREATE DATABASE ${DB_NAME} OWNER ${DB_USER};"
}

echo "==> 4/6 Menyiapkan berkas .env"
if [ ! -f "${APP_DIR}/.env" ]; then
  cp "${APP_DIR}/deploy/env.production.sample" "${APP_DIR}/.env"
  echo "    .env dibuat dari contoh. EDIT dulu kredensialnya:"
  echo "    nano ${APP_DIR}/.env   (isi DB_USER, DB_PASS, DB_NAME)"
  echo "    Lalu jalankan ulang script ini untuk melanjutkan migrasi."
  exit 0
fi

echo "==> 5/6 Migrasi database (membuat tabel & data awal)"
php "${APP_DIR}/database/migrate.php"

echo "==> 6/6 Memasang konfigurasi Nginx"
cp "${APP_DIR}/deploy/nginx-kolegaops.conf" /etc/nginx/sites-available/kolegaops
ln -sf /etc/nginx/sites-available/kolegaops /etc/nginx/sites-enabled/kolegaops
rm -f /etc/nginx/sites-enabled/default
chown -R www-data:www-data "${APP_DIR}"
nginx -t
systemctl reload nginx

echo
echo "Selesai. Buka http://kolegaops.my.id untuk memeriksa."
echo "Langkah berikutnya (manual): pasang HTTPS dengan certbot — lihat DEPLOY.md bagian 8."
