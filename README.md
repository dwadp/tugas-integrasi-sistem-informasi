# Integrasi Sistem Informasi — Laravel (REST, GraphQL, Webhook Midtrans)

## Menjalankan
Pilih salah satu lingkungan development. Hasilnya sama: aplikasi berjalan di `http://localhost:8000` dengan database PostgreSQL.

| Pilihan | Sistem operasi | Yang dibutuhkan |
|---|---|---|
| [Laravel Sail](#laravel-sail-docker) (utama) | macOS, Linux, Windows (WSL2) | Docker |
| [Laravel Herd](#laravel-herd) | macOS, Windows | Herd dan PostgreSQL |
| [Laragon](#laragon) | Windows | Laragon dan PostgreSQL |

### Laravel Sail (Docker)
Lingkungan development memakai [Laravel Sail](https://laravel.com/docs/sail) dengan PHP 8.4 dan PostgreSQL 18. Yang dibutuhkan hanya Docker dan Docker Compose; PHP dan Composer tidak perlu dipasang di komputer.

Pertama kali, pasang dependensi lewat container:
```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```
Lalu jalankan aplikasi:
```bash
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed    # http://localhost:8000
```
Perintah lain:
```bash
./vendor/bin/sail artisan route:list --path=api/v1
./vendor/bin/sail psql                      # masuk ke PostgreSQL
./vendor/bin/sail test
./vendor/bin/sail composer lint            # rapikan kode dengan Laravel Pint (pint.json)
./vendor/bin/sail composer lint:check      # hanya memeriksa, tidak mengubah file
./vendor/bin/sail stop                      # berhenti, data tetap tersimpan
```
Data PostgreSQL disimpan di volume Docker, jadi tidak hilang saat container dimatikan. `sail down -v` menghapusnya.

### Laravel Herd
1. Pasang [Laravel Herd](https://herd.laravel.com/download), lalu pakai PHP 8.4 (`composer.lock` membutuhkan minimal PHP 8.4.1):
   ```bash
   herd php:install 8.4
   herd use 8.4
   ```
2. Siapkan PostgreSQL. Herd Pro (berbayar) menyediakannya di menu Services. Untuk Herd versi gratis, pasang sendiri, misalnya dengan [DBngin](https://dbngin.com) atau [installer resmi PostgreSQL](https://www.postgresql.org/download/).
3. Lanjutkan ke [langkah tanpa Docker](#langkah-tanpa-docker-herd-dan-laragon). User PostgreSQL di Herd Pro adalah `root` tanpa password.

### Laragon
1. Pasang [Laragon](https://laragon.org/download) (versi 7 ke atas memerlukan lisensi). Pastikan versi PHP yang aktif 8.4; versi lain bisa ditambahkan dari menu Laragon.
2. Tambahkan PostgreSQL lewat **Menu > Tools > Quick add > PostgreSQL**, lalu klik **Start All**.
3. Aktifkan ekstensi `pdo_pgsql` lewat **Menu > PHP > Extensions**.
4. Buka **Menu > Terminal**, lalu lanjutkan ke langkah di bawah. User PostgreSQL di Laragon adalah `postgres`.

### Langkah tanpa Docker (Herd dan Laragon)
1. Pastikan versi PHP dan driver PostgreSQL sudah benar. Daftar yang muncul harus memuat `pdo_pgsql`:
   ```bash
   php -v
   php -m
   ```
2. Buat dua database lewat TablePlus, HeidiSQL, atau `psql`. Database `testing` dipakai oleh `php artisan test`:
   ```sql
   CREATE DATABASE integrasi_mahasiswa;
   CREATE DATABASE testing;
   ```
3. Dari folder proyek, pasang dependensi dan siapkan `.env`:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
4. Ubah koneksi database di `.env`. Nilai bawaannya (`DB_HOST=pgsql`) hanya berlaku untuk Sail:
   ```ini
   DB_HOST=127.0.0.1
   DB_USERNAME=postgres   # Herd Pro: root
   DB_PASSWORD=           # isi sesuai password PostgreSQL Anda
   ```
5. Buat tabel beserta data awal, lalu jalankan server:
   ```bash
   php artisan migrate --seed
   php artisan serve      # http://localhost:8000
   ```

Perintah lain sama dengan Sail, hanya awalannya berbeda: `./vendor/bin/sail artisan ...` menjadi `php artisan ...`, dan `./vendor/bin/sail composer lint` menjadi `composer lint`.

## Penggunaan
- REST: `/api/v1/mahasiswa` · GraphQL: `POST /graphql` · Webhook: `POST /api/webhooks/midtrans`
- Postman: import collection sesuai bab dari folder `postman/`:
  - Bab 1: `postman/bab-1-rest-api.postman_collection.json`
  - Bab 2: `postman/bab-2-graphql.postman_collection.json`
  - Bab 3: `postman/bab-3-membership-webhook.postman_collection.json`
- Bab 3: isi `MIDTRANS_SERVER_KEY` di `.env` (jangan di-commit), jalankan `ngrok http 8000`, dan isi Payment Notification URL di dashboard Midtrans Sandbox dengan `https://<ngrok>/api/webhooks/midtrans`.
