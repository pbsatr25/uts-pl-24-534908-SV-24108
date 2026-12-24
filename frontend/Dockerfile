# syntax=docker/dockerfile:1

# ===========================================================================
# Image frontend Vue 3 dengan multi-stage build:
#   build   -> Node.js menjalankan `npm ci` dan `npm run build` (menghasilkan dist/)
#   runtime -> Nginx non-root yang hanya berisi dist/ dan konfigurasi Nginx
# Node.js, node_modules, dan kode sumber tidak ikut ke image akhir.
# Build context: folder frontend/  ->  docker build -t uts-frontend ./frontend
# ===========================================================================
# Versi dikunci sampai patch DAN digest sha256 (tag bisa ditimpa, digest tidak). Varian alpine = kecil.
ARG NODE_IMAGE=node:24.21.0-alpine3.24@sha256:ebfe2f90462722a7a4de65e91990e97fe0d401c70e0e762c5b53302f905ec1c1
ARG NGINX_IMAGE=nginxinc/nginx-unprivileged:1.31.7-alpine3.24@sha256:b5047b9b76845eac124358373c6852377c52e4b05834a47647e955dd91cb8f1e

# ---------------------------------------------------------------------------
# Tahap 1 - build
# ---------------------------------------------------------------------------
FROM ${NODE_IMAGE} AS build

WORKDIR /app

# Berkas dependency disalin lebih dulu: layer `npm ci` tetap diambil dari cache
# selama package.json dan package-lock.json tidak berubah.
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY . .

# VITE_API_URL ikut tertanam di berkas JavaScript hasil build, jadi hanya boleh
# berisi nilai publik. "/api" berarti browser memanggil origin yang sama,
# lalu Nginx meneruskannya ke container backend.
ARG VITE_API_URL=/api
ENV VITE_API_URL=${VITE_API_URL}

RUN npm run build

# ---------------------------------------------------------------------------
# Tahap 2 - runtime
# ---------------------------------------------------------------------------
FROM ${NGINX_IMAGE} AS runtime

# Tambalan keamanan paket Alpine (Trivy: brotli, openssl, curl, musl, zlib, ...) diambil saat
# build. Butuh root sebentar; setelah itu kembali ke uid 101 lewat USER di bawah.
USER root
RUN apk upgrade --no-cache

# Template diproses envsubst saat container start menjadi /etc/nginx/conf.d/default.conf.
COPY nginx/default.conf.template /etc/nginx/templates/default.conf.template
# Header keamanan di-include oleh default.conf. Sengaja di luar conf.d/ agar tidak ikut
# ter-include otomatis di level http oleh nginx.conf.
COPY nginx/security-headers.conf /etc/nginx/snippets/security-headers.conf

# Hanya hasil build (dist/) yang diambil dari tahap 1.
COPY --from=build /app/dist /usr/share/nginx/html

# Alamat backend di network Docker. "backend" adalah nama service di
# docker-compose.yml; bisa diganti saat run tanpa build ulang.
# NGINX_ENTRYPOINT_LOCAL_RESOLVERS meminta entrypoint image Nginx mengisi
# NGINX_LOCAL_RESOLVERS dari /etc/resolv.conf (DNS internal Docker) untuk template.
ENV API_UPSTREAM=http://backend:8000 \
    NGINX_ENTRYPOINT_LOCAL_RESOLVERS=1

# Ditulis eksplisit walaupun base image nginx-unprivileged sudah memakai uid 101:
# Dockerfile ini sendiri yang menjamin container tidak berjalan sebagai root.
# Berkas di /usr/share/nginx/html milik root, jadi nginx hanya bisa membacanya.
USER 101

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -q --spider http://127.0.0.1:8080/healthz || exit 1
