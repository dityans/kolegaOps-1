# Panduan Deploy KolegaOps ke VPS (Manual)

Panduan menjalankan KolegaOps di VPS Ubuntu dengan **Nginx + PHP-FPM + PostgreSQL**
untuk domain **kolegaops.my.id**. Jalankan perintah di bawah lewat SSH ke VPS.

Stack: PHP 8.3 (native, tanpa framework), PostgreSQL, Nginx.

## 1. Arahkan domain ke VPS

Di pengelola DNS domain `kolegaops.my.id`, buat dua record A ke alamat IP publik VPS:

| Tipe | Nama | Nilai |
| --- | --- | --- |
| A | `@` | IP_VPS |
| A | `www` | IP_VPS |

Tunggu propagasi (biasanya beberapa menit). Uji: `ping kolegaops.my.id` harus menunjuk ke IP VPS.
Jika memakai Cloudflare, nonaktifkan dulu proxy (awan abu-abu) saat memasang SSL di langkah 7.

## 2. Pasang paket yang dibutuhkan

```bash
sudo apt update
sudo apt install -y nginx postgresql php8.3-fpm php8.3-pgsql php8.3-cli git
```

Cek versi PHP-FPM yang terpasang (`ls /run/php/`). Bila bukan `php8.3-fpm.sock`,
sesuaikan nama sock di berkas konfigurasi Nginx.

## 3. Siapkan database PostgreSQL

```bash
sudo -u postgres psql
```

Di dalam psql, buat user dan database:

```sql
CREATE USER kolegaops WITH PASSWORD 'KATA_SANDI_KUAT';
CREATE DATABASE kolegaops_db OWNER kolegaops;
\q
```

## 4. Ambil kode ke server

```bash
sudo mkdir -p /var/www
sudo git clone https://github.com/faradizalovy/kolegaOps.git /var/www/kolegaops
sudo chown -R www-data:www-data /var/www/kolegaops
```

## 5. Buat berkas .env

```bash
cd /var/www/kolegaops
sudo cp deploy/env.production.sample .env
sudo nano .env
```

Isi `DB_USER`, `DB_PASS`, dan `DB_NAME` sesuai langkah 3. Simpan (Ctrl+O, Enter, Ctrl+X).
Berkas `.env` tidak ikut Git (sudah di `.gitignore`), jadi kata sandi aman.

## 6. Jalankan migrasi database

```bash
php database/migrate.php
```

Perintah ini membuat seluruh tabel dan data awal, termasuk akun:
owner / admin123 dan kasir / kasir123. **Ganti kata sandi akun ini setelah live.**

## 7. Pasang konfigurasi Nginx

```bash
sudo cp deploy/nginx-kolegaops.conf /etc/nginx/sites-available/kolegaops
sudo ln -s /etc/nginx/sites-available/kolegaops /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

Buka `http://kolegaops.my.id` di browser. Halaman login seharusnya muncul.

## 8. Pasang HTTPS (SSL gratis Let's Encrypt)

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d kolegaops.my.id -d www.kolegaops.my.id
```

Ikuti petunjuknya; pilih redirect HTTP ke HTTPS. Setelah selesai, buka
`https://kolegaops.my.id`. Sertifikat diperbarui otomatis.

## 9. Perawatan

Mengambil pembaruan kode dari GitHub:

```bash
cd /var/www/kolegaops
sudo -u www-data git pull
```

Bila ada perubahan struktur tabel, jalankan lagi `php database/migrate.php`
(ini menghapus data lama; lakukan hanya bila memang perlu reset).

## Catatan keamanan

- Ganti kata sandi akun owner dan kasir bawaan setelah aplikasi live.
- Pakai kata sandi database yang kuat dan jangan pernah commit berkas `.env`.
- Document root diarahkan ke `public/` agar `.env` dan kode inti tidak bisa
  diakses dari browser.
