# syntax=docker/dockerfile:1

# ===========================================================================
# Image backend Laravel 12 yang dilayani FrankenPHP (Caddy + PHP dalam satu binary),
# menggantikan `php artisan serve` maupun PHP-FPM + Nginx.
#
# Versi dikunci sampai patch (FrankenPHP 1.14.2, PHP 8.2.37, Alpine), bukan latest,
# DAN sampai digest sha256: tag masih bisa ditimpa pemiliknya (re-push), digest tidak.
# Varian alpine dipilih karena kecil: makin sedikit paket, makin sedikit celah.
# 1.14.0 menggantikan 1.12.7: binary Go FrankenPHP versi lama membawa 20 CVE HIGH/CRITICAL (Trivy).
# 1.14.2 menggantikan 1.14.0: binary 1.14.0 dikompilasi dengan Go 1.27.4 (5 CVE HIGH stdlib + x/net).
# Build context: folder backend/  ->  docker build -t uts-backend ./backend
# ===========================================================================
ARG FRANKENPHP_IMAGE=dunglas/frankenphp:1.14.2-php8.2.37-alpine@sha256:3df8e6c7e71b5f417680a702d963ef03fc067ac5fe433e87457a4c8885f374c5

# ---------------------------------------------------------------------------
# Tahap 1 - vendor
# Memasang dependency Composer. Composer dan cache unduhannya hanya ada
# di tahap ini dan tidak ikut ke image akhir.
# ---------------------------------------------------------------------------
FROM ${FRANKENPHP_IMAGE} AS vendor

COPY --from=composer:2.8.12@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c /usr/bin/composer /usr/bin/composer

WORKDIR /app

# composer.json dan composer.lock disalin dan dipasang SEBELUM kode aplikasi:
# layer `composer install` tetap diambil dari cache selama dependency tidak berubah,
# walaupun kode aplikasi berubah.
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress \
    --no-scripts --no-autoloader

# Baru setelah itu kode aplikasi disalin (berkas yang tidak perlu disaring .dockerignore).
COPY . .

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# ---------------------------------------------------------------------------
# Tahap 2 - runtime
# Hanya FrankenPHP, ekstensi yang dibutuhkan, kode aplikasi, dan vendor/.
# ---------------------------------------------------------------------------
FROM ${FRANKENPHP_IMAGE} AS runtime

# apk upgrade: base image dikunci digest, tapi paket Alpine di dalamnya bisa sudah punya tambalan
# keamanan (Trivy: brotli, openssl, curl, musl, zlib, ...). Tambalan diambil saat build.
# pdo_mysql untuk MySQL di Docker Compose. opcache dan pdo_sqlite sudah bawaan image.
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql

# Konfigurasi produksi PHP bawaan image (display_errors=Off, dsb) + pengaturan proyek.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/app.ini $PHP_INI_DIR/conf.d/zz-app.ini
COPY docker/caddy/access-log.caddy /etc/frankenphp/access-log.caddy

# User biasa tanpa hak root. Caddy (FrankenPHP) butuh menulis ke /config/caddy dan /data/caddy.
RUN addgroup -S -g 1000 laravel \
    && adduser -S -D -H -u 1000 -G laravel -h /app laravel \
    && mkdir -p /config/caddy /data/caddy \
    && chown -R laravel:laravel /config /data

WORKDIR /app

# Least privilege: kode aplikasi dan vendor/ tetap milik root, jadi user laravel hanya bisa
# MEMBACANYA. Kalau penyerang berhasil menjalankan kode sebagai laravel, ia tidak bisa
# mengubah kode aplikasi. Hanya folder yang memang ditulis Laravel saat berjalan yang
# diserahkan ke laravel lewat COPY --chown (bukan dengan menghapus USER).
COPY --from=vendor /app /app
COPY --from=vendor --chown=laravel:laravel /app/storage /app/storage
COPY --from=vendor --chown=laravel:laravel /app/bootstrap/cache /app/bootstrap/cache
COPY --from=vendor --chown=laravel:laravel /app/database /app/database
COPY --from=vendor --chown=laravel:laravel /app/.env.example /app/.env

# COPY --chown hanya mengubah pemilik ISI yang disalin, bukan folder tujuannya yang sudah
# dibuat COPY pertama. Tiga folder itu sendiri diserahkan ke laravel (non-rekursif, tanpa
# menggandakan isi layer) supaya Laravel bisa membuat berkas baru di dalamnya.
RUN chown laravel:laravel storage bootstrap/cache database \
    && chmod +x docker/entrypoint.sh

# LOG_CHANNEL=stdout: log Laravel ditulis ke stdout sebagai JSON, bukan ke storage/logs di dalam
# container, sehingga dikumpulkan Docker (`docker compose logs backend`) dan ikut dirotasi Docker.
#
# Hanya nilai yang TIDAK rahasia. APP_KEY, password basis data, dan sejenisnya
# diberikan saat container dijalankan (docker run -e / docker compose + .env),
# karena isi Dockerfile ikut tersimpan di metadata image dan bisa dibaca siapa pun.
#
# CADDY_SERVER_EXTRA_DIRECTIVES menyalakan access log Caddy (mati secara bawaan) lewat
# docker/caddy/access-log.caddy, sehingga setiap request API tercatat di `docker logs` sebagai
# bukti dilayani FrankenPHP. IP klien dihapus dari log; header Authorization disamarkan (REDACTED).
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stdout \
    LOG_LEVEL=info \
    SERVER_NAME=:8000 \
    SERVER_ROOT=/app/public \
    CADDY_GLOBAL_OPTIONS="admin off" \
    CADDY_SERVER_EXTRA_DIRECTIVES="import /etc/frankenphp/access-log.caddy"

USER laravel

EXPOSE 8000

# Docker memanggil endpoint /health secara berkala. /health benar-benar memeriksa basis data
# dan cache, lalu membalas 503 bila salah satunya bermasalah (wget keluar dengan kode gagal).
# Tiga kali gagal berturut-turut = status unhealthy. docker-compose.yml menimpa nilai ini.
HEALTHCHECK --interval=10s --timeout=8s --start-period=40s --retries=3 \
    CMD wget -q --spider http://127.0.0.1:8000/health || exit 1

ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
