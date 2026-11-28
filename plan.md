# Plan: Perpanjang Tenggat Tugas

Rujukan: [PRD.md](PRD.md), [erd.md](erd.md), [openapi.yaml](openapi.yaml).
Branch kerja: `feature/perpanjang-tenggat`. Satu langkah = satu commit, dikerjakan berurutan.

## Langkah 1: Dokumen rancangan

- Isi: `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`.
- Selesai bila: keempat file ada di repo, PRD berisi 4 bagian dan acceptance criteria
  bernomor, dan `openapi.yaml` lolos validasi OpenAPI 3.0.
- Commit: `docs: tambahkan prd, erd, openapi, dan plan perpanjang tenggat`

## Langkah 2: Tabel dan model

- Isi: migrasi tabel `perpanjangan_tenggat` sesuai `erd.md` (FK cascade, NOT NULL,
  `UNIQUE (tugas_id, ke)`, `CHECK` untuk MySQL), model `PerpanjanganTenggat`, dan
  relasi `Tugas::perpanjangan()`.
- Selesai bila: `php artisan migrate:fresh` berhasil di SQLite lokal dan di MySQL
  Docker Compose, dan seluruh tes lama tetap lolos.
- Commit: `feat: tambahkan tabel dan model perpanjangan tenggat`

## Langkah 3: Tes lebih dulu

- Isi: `tests/Feature/Api/PerpanjanganTenggatTest.php` yang menguji acceptance
  criteria 1 sampai 7 dari PRD.
- Selesai bila: tes baru **gagal** (endpoint belum ada) sementara tes lama tetap lolos.
- Commit: `test: tambahkan tes perpanjang tenggat sesuai acceptance criteria`

## Langkah 4: Endpoint API

- Isi: route `GET` dan `POST /api/tugas/{tugas}/perpanjangan`, validasi, controller,
  resource, dan jumlah perpanjangan pada data tugas.
- Selesai bila: tes dari langkah 3 **lolos tanpa diubah sedikit pun**, seluruh tes lain
  tetap lolos, dan `vendor/bin/pint --test` bersih.
- Commit: `feat: tambahkan endpoint perpanjang tenggat tugas`

## Langkah 5: Frontend

- Isi: fungsi API di `src/lib/api.js`, tombol **Perpanjang** dengan form tanggal dan
  alasan, serta keterangan `Diperpanjang n/3` di halaman Daftar Tugas.
- Selesai bila: `npm run lint`, `npm run test:unit -- --run`, dan `npm run build` lolos,
  dan perpanjangan berhasil dilakukan dari browser lewat `docker compose up -d --build`
  (`http://localhost:8080`).
- Commit: `feat: tambahkan tombol perpanjang tenggat di daftar tugas`
