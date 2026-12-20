# CloudStream — Panduan Aplikasi & Implementasi Load Balancer

**CloudStream** adalah platform web streaming video ringan berbasis **Laravel** untuk proyek tugas besar Cloud Computing: **"Implementasi Load Balancer dalam Aplikasi Web Streaming Video"**.

Dokumen ini disusun sebagai panduan lengkap untuk anggota tim agar dapat memahami isi web, menjalankannya di komputer lokal, serta menjadikannya patokan saat men-setup **Load Balancer (AWS ALB / Nginx)**, **Amazon S3**, dan **CloudFront CDN**.

---

## 1. Penjelasan Web & Arsitektur

### Apa yang Dilakukan Aplikasi Ini?
CloudStream memungkinkan pengguna mengunggah video `.mp4` (beserta thumbnail opsional), mencari video di katalog, dan menontonnya langsung melalui pemutar HTML5 `<video>`. Seluruh halaman utama, upload, dan health check dibuat **tanpa login** agar memudahkan proses demo dan pengujian beban (*load testing* dengan JMeter / Locust).

### Mengapa Arsitekturnya Harus *Stateless*?
Saat aplikasi dijalankan di **lebih dari satu server (EC2)** di belakang Load Balancer, request dari satu pengguna yang sama bisa diarahkan ke server yang berbeda-beda (misal request ke-1 ke EC2-A, request ke-2 ke EC2-B).

Jika aplikasi menyimpan session, cache, atau file video secara lokal di masing-masing EC2, user akan mengalami error atau video tidak ditemukan saat trafik berpindah server. Karena itu, CloudStream dirancang **100% stateless**:

```text
                        ┌───────────────────────────────┐
                        │     User / JMeter / Locust    │
                        └───────┬───────────────┬───────┘
                                │               │
                 HTTP / HTML    │               │  Video (.mp4) & Thumbnail
                                ▼               ▼
                    ┌───────────────────┐   ┌─────────────────────────┐
                    │   Load Balancer   │   │  Amazon CloudFront CDN  │
                    │  (AWS ALB/Nginx)  │   │  (opsional di Sk. 3)    │
                    └────┬─────────┬────┘   └────────────┬────────────┘
                         │         │                     │
              ┌──────────▼─┐     ┌─▼──────────┐          │
              │ EC2 Node 1 │     │ EC2 Node 2 │          │
              │ (Laravel)  │     │ (Laravel)  │          │
              └─────┬──┬───┘     └───┬──┬─────┘          │
                    │  │             │  │                │
       Session,     │  └──────┬──────┘  │  Upload &      │ Origin
       Cache &      │         │         │  Read Media    ▼
       Metadata     ▼         ▼         ▼         ┌─────────────┐
               ┌──────────────────┐               │  Amazon S3  │
               │   MySQL / RDS    │               │   Bucket    │
               │ (DB Terpusat)    │               └─────────────┘
               └──────────────────┘
```

### Fitur & Endpoint Utama

| Endpoint / Method | Fungsi | File Terkait |
|---|---|---|
| `GET /` | Katalog video grid responsif (12 video/halaman) + pencarian `/?q=kata_kunci` | `VideoController@index`, `resources/views/videos/index.blade.php` |
| `GET /videos/create` | Form upload video `.mp4` + thumbnail opsional + indikator progres | `VideoController@create`, `resources/views/videos/create.blade.php` |
| `POST /videos` | Validasi & simpan media ke disk aktif (`MEDIA_DISK`) tanpa transcoding | `StoreVideoRequest`, `VideoController@store` |
| `GET /videos/{slug}` | Halaman pemutar HTML5 `<video>`, increment `views_count`, info delivery media | `VideoController@show`, `resources/views/videos/show.blade.php` |
| `DELETE /videos/{slug}` | Hapus record database beserta file video & thumbnail dari storage aktif | `VideoController@destroy` |
| `GET /health` | Health check JSON ringan untuk Load Balancer (`200 OK` / `503 Error`) | `HealthController` |

### Fitur Observability (Untuk Demo & Pengujian)
1. **Header HTTP Otomatis (`AddServerHeader`):** Setiap response membawa header:
   - `X-Served-By`: nama node server (`SERVER_NAME` di `.env`, atau otomatis `gethostname()` EC2).
   - `X-Media-Disk`: mode storage aktif (`public` atau `s3`).
2. **Badge Footer & Panel Teknis Player:** Di bagian bawah setiap halaman terdapat indikator **Served by**, **Storage Mode** (`Local Disk` / `Direct S3` / `CloudFront CDN ON`), dan link cepat ke `/health`.
3. **Tanpa Build Step di EC2:** Frontend memakai **Tailwind CSS via CDN** di `resources/views/layouts/app.blade.php` sehingga EC2 kecil (`t2.micro`/`t3.micro`) tidak perlu install Node.js atau menjalankan `npm run build`.

---

## 2. Cara Menjalankan di Lokal (Laptop / Laragon)

### Prasyarat
- **PHP 8.2+** (ekstensi aktif: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `curl`, `xml`)
- **Composer**
- **MySQL 8.0+** (misal bawaan Laragon)

### Langkah-Langkah

```bash
# 1. Masuk ke folder project lalu install dependensi PHP
composer install

# 2. Salin .env.example menjadi .env (jika belum ada) dan buat APP_KEY
cp .env.example .env
php artisan key:generate
```

3. **Buat database MySQL** bernama `cloudstream_db` (via HeidiSQL / phpMyAdmin / CLI MySQL):
   ```sql
   CREATE DATABASE IF NOT EXISTS cloudstream_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Pastikan konfigurasi database di `.env` sesuai dengan MySQL lokal Anda:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cloudstream_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan migrasi dan link storage:**
   ```bash
   # Membuat tabel videos, sessions, cache, jobs, users
   php artisan migrate

   # Membuat symlink public/storage -> storage/app/public (wajib untuk mode MEDIA_DISK=public)
   php artisan storage:link
   ```

5. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```
   Buka di browser:
   - Aplikasi: `http://localhost:8000`
   - Health check: `http://localhost:8000/health`

6. **Menjalankan Automated Tests (Opsional untuk verifikasi):**
   ```bash
   php artisan test --compact
   ```

---

## 3. Panduan Load Balancer (Patokan Setup & Deploy AWS)

Gunakan bagian ini sebagai patokan tim saat men-deploy ke **AWS EC2 + Application Load Balancer (ALB)** atau saat melakukan simulasi Load Balancer.

### A. 5 Aturan Wajib agar Multi-EC2 Tidak Error
1. **`APP_KEY` Harus Identik di Semua EC2:** Salin nilai `APP_KEY=...` yang sama persis ke `.env` setiap instance EC2. Jika berbeda, cookie session dan CSRF token dari EC2-1 akan ditolak saat request berikutnya masuk ke EC2-2.
2. **Database Harus Terpusat (RDS / MySQL Bersama):** Semua EC2 wajib mengarah ke `DB_HOST` yang sama (endpoint AWS RDS), **jangan** pakai `127.0.0.1` pada mode multi-EC2.
3. **Media Disk Harus Terpusat (`MEDIA_DISK=s3`):** Untuk 2+ EC2, wajib gunakan S3 agar file yang di-upload ke EC2-1 bisa diputar saat request masuk ke EC2-2.
4. **S3 Bucket Policy (Tanpa ACL):** Aplikasi sengaja tidak mengirim ACL `'public'` saat upload ke S3 agar aman dari error `AccessControlListNotSupported` pada bucket S3 modern (*Bucket owner enforced*). Atur akses baca melalui **CloudFront OAC** (disarankan) atau **S3 Bucket Policy** (`s3:GetObject`).
5. **Config Caching:** Jika mengubah `.env` di server EC2, selalu jalankan:
   ```bash
   php artisan config:clear && php artisan config:cache
   ```

---

### B. Setup di Setiap Instance EC2 (Ubuntu 22.04 / 24.04)

1. **Install Nginx & PHP-FPM:**
   ```bash
   sudo apt update && sudo apt install -y nginx php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd unzip git composer
   ```

2. **Deploy Project & Permission:**
   ```bash
   cd /var/www/cloudstream
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   # Edit .env sesuai Skenario (pastikan APP_KEY sama antar EC2!)
   sudo chown -R www-data:www-data storage bootstrap/cache
   sudo chmod -R 775 storage bootstrap/cache
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   *(Jalankan `php artisan migrate --force` cukup sekali dari salah satu EC2 yang terhubung ke RDS).*

3. **Naikkan Batas Upload PHP-FPM** (`/etc/php/8.3/fpm/php.ini`):
   ```ini
   upload_max_filesize = 256M
   post_max_size = 256M
   max_execution_time = 300
   max_input_time = 300
   memory_limit = 512M
   ```
   Lalu restart: `sudo systemctl restart php8.3-fpm`

4. **Konfigurasi Nginx** (`/etc/nginx/sites-available/cloudstream`):
   ```nginx
   server {
       listen 80 default_server;
       server_name _;

       root /var/www/cloudstream/public;
       index index.php index.html;

       client_max_body_size 256M;
       client_body_timeout 300s;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ \.php$ {
           include snippets/fastcgi-php.conf;
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;
           fastcgi_read_timeout 300s;
       }

       location ~ /\.(?!well-known).* {
           deny all;
       }
   }
   ```
   Aktifkan dan reload Nginx:
   ```bash
   sudo ln -sf /etc/nginx/sites-available/cloudstream /etc/nginx/sites-enabled/cloudstream
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo nginx -t && sudo systemctl reload nginx
   ```

---

### C. Patokan Konfigurasi AWS Application Load Balancer (ALB)

1. **Target Group:**
   - **Target type:** `Instances`
   - **Protocol / Port:** `HTTP` / `80`
   - **Health Check Path:** `/health`
   - **Success codes:** `200`
   - **Healthy threshold:** `2`, **Interval:** `15-30s`
   - **Stickiness (Sticky Sessions):** **Matikan (OFF)** agar algoritma *Round Robin* membagi trafik merata ke semua EC2 dan perpindahan node terlihat jelas saat demo.
   - **Registered Targets:** Masukkan `EC2-1` dan `EC2-2` pada port `80`.
2. **Load Balancer (ALB):**
   - **Listener:** `HTTP :80` (atau `HTTPS :443` jika pakai ACM SSL) meneruskan ke Target Group di atas.
   - **Attributes → Idle timeout:** Naikkan dari `60s` ke `180s`–`300s` jika akan mendemokan upload video ~200MB lewat ALB.
3. **Security Groups:**
   - **ALB SG:** Buka port `80` (dan `443`) dari `0.0.0.0/0`.
   - **EC2 SG:** Buka port `80` hanya dari **ALB Security Group** (dan port `22` untuk SSH Anda).
   - **RDS SG:** Buka port `3306` hanya dari **EC2 Security Group**.

*(Alternatif jika membuat Load Balancer manual dengan Nginx pada 1 node khusus LB: gunakan blok `upstream cloudstream_pool { server <IP-EC2-1>:80; server <IP-EC2-2>:80; }` dengan `proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;` dan `proxy_set_header X-Forwarded-Proto $scheme;`. Aplikasi sudah mendukungnya lewat `TrustProxies`.)*

---

### D. Patokan `.env` untuk 3 Skenario Pengujian

#### Skenario 1: 1 EC2 tanpa Load Balancer & tanpa CDN (`MEDIA_DISK=public`)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://<PUBLIC-IP-EC2-1>

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cloudstream_db
DB_USERNAME=cloudstream_user
DB_PASSWORD=<password>

SESSION_DRIVER=database
CACHE_STORE=database

SERVER_NAME=ec2-node-1
MEDIA_DISK=public
VIDEO_MAX_UPLOAD_MB=200
```

#### Skenario 2: 2 EC2 + Load Balancer tanpa CDN (`MEDIA_DISK=s3` Direct)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://<DNS-ALB-ANDA>

DB_CONNECTION=mysql
DB_HOST=<ENDPOINT-RDS-MYSQL>
DB_PORT=3306
DB_DATABASE=cloudstream_db
DB_USERNAME=admin
DB_PASSWORD=<password-rds>

SESSION_DRIVER=database
CACHE_STORE=database

# Kosongkan SERVER_NAME agar otomatis membaca hostname masing-masing EC2
SERVER_NAME=
MEDIA_DISK=s3
VIDEO_MAX_UPLOAD_MB=200

AWS_ACCESS_KEY_ID=<IAM-ACCESS-KEY>
AWS_SECRET_ACCESS_KEY=<IAM-SECRET-KEY>
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=<NAMA-BUCKET-S3>
AWS_URL=
AWS_USE_PATH_STYLE_ENDPOINT=false
```

#### Skenario 3: 2 EC2 + Load Balancer + S3 + CloudFront CDN (`MEDIA_DISK=s3` + `AWS_URL`)
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<DOMAIN-ALB-ATAU-CUSTOM-DOMAIN>

DB_CONNECTION=mysql
DB_HOST=<ENDPOINT-RDS-MYSQL>
DB_PORT=3306
DB_DATABASE=cloudstream_db
DB_USERNAME=admin
DB_PASSWORD=<password-rds>

SESSION_DRIVER=database
CACHE_STORE=database

SERVER_NAME=
MEDIA_DISK=s3
VIDEO_MAX_UPLOAD_MB=200

AWS_ACCESS_KEY_ID=<IAM-ACCESS-KEY>
AWS_SECRET_ACCESS_KEY=<IAM-SECRET-KEY>
AWS_DEFAULT_REGION=ap-southeast-1
AWS_BUCKET=<NAMA-BUCKET-S3>
AWS_URL=https://<DISTRO-ID>.cloudfront.net
AWS_USE_PATH_STYLE_ENDPOINT=false
```

---

### E. Cara Membuktikan & Menguji Load Balancer Bekerja

1. **Via Browser (Demo Visual):**
   - Buka URL Load Balancer (`http://<DNS-ALB>`).
   - Lihat badge **Served by** di footer kanan bawah, lalu tekan **Refresh (`F5`)** beberapa kali: nama server akan bergantian antara EC2-1 dan EC2-2, sementara daftar video tetap sama.
   - Buka satu video lalu cek kotak **Informasi Teknis Delivery Media** untuk memastikan **Stream URL Endpoint** mengarah ke S3 (Skenario 2) atau CloudFront `*.cloudfront.net` (Skenario 3).

2. **Via Terminal (`curl`) untuk Cek Header & Health:**
   ```bash
   # Cek perpindahan node lewat header X-Served-By
   curl -I http://<DNS-ALB>/

   # Cek status health endpoint (HTTP 200 JSON)
   curl -s http://<DNS-ALB>/health
   ```

3. **Via Load Testing (JMeter / Locust):**
   - Targetkan endpoint `GET /`, `GET /videos/{slug}`, dan `GET /health` melalui DNS ALB.
   - Pastikan seluruh instance EC2 dalam Target Group berstatus `Healthy` dan pantau metrik *Response Time*, *Throughput*, serta *Error Rate* untuk membandingkan Skenario 1, 2, dan 3.
