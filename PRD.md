# PRD: Perpanjang Tenggat Tugas

## Masalah

Di To-Do List saat ini, tenggat tugas bisa diundur sesuka hati lewat form Ubah Tugas,
tanpa jejak apa pun. Pengguna tidak bisa melihat tugas mana yang terus-menerus ditunda,
berapa kali, dan kenapa. Tugas yang seharusnya dikerjakan bisa diundur tanpa akhir.

Fitur ini menyediakan cara resmi untuk memperpanjang tenggat: dibatasi jumlah dan
jaraknya, wajib memberi alasan, dan setiap perpanjangan tersimpan sebagai riwayat.

## Penggunanya siapa

Pengguna To-Do List yang sudah login dan memiliki tugas bertenggat, misalnya mahasiswa
yang mencatat tugas kuliah. Pengguna hanya bisa memperpanjang dan melihat riwayat
perpanjangan **tugas miliknya sendiri**.

## Out of scope

- Mengunci kolom `tenggat` di form Ubah Tugas yang sudah ada (form lama tetap bisa
  mengubah tenggat seperti sebelumnya).
- Membatalkan, mengubah, atau menghapus perpanjangan yang sudah tercatat.
- Persetujuan pihak lain (dosen/atasan) sebelum perpanjangan berlaku.
- Notifikasi atau pengingat menjelang tenggat.
- Mengatur batas jumlah atau jarak perpanjangan per pengguna (angkanya tetap).

## Acceptance criteria

Contoh memakai tugas milik user yang login dengan `tenggat = 2026-12-10` dan
`status = belum`, kecuali disebut lain.

1. **Berhasil.** `POST /api/tugas/{id}/perpanjangan` dengan
   `{"tenggat_baru": "2026-12-15", "alasan": "Menunggu data dari dosen"}` dibalas **201**
   dengan `ke = 1`, `tenggat_lama = 2026-12-10`, `tenggat_baru = 2026-12-15`.
   Setelah itu `tenggat` tugas menjadi `2026-12-15`.
2. **Maksimal 3 kali per tugas.** Setelah tiga perpanjangan berhasil, permintaan
   **ke-4** dibalas **422** dengan error pada field `tugas`, dan `tenggat` tugas tidak berubah.
3. **Paling jauh 7 hari dari tenggat lama** (aturan bisnis). Dari `tenggat = 2026-12-10`:
   `tenggat_baru = 2026-12-17` diterima (201), `2026-12-18` ditolak **422**,
   dan `2026-12-10` atau tanggal sebelumnya ditolak **422** (harus lebih lambat dari tenggat lama).
   Error ada pada field `tenggat_baru`.
4. **Hanya tugas yang masih berjalan dan bertenggat.** Tugas dengan `status = selesai`
   atau `tenggat` kosong dibalas **422** dengan error pada field `tugas`.
5. **Alasan wajib.** Tanpa `alasan`, atau `alasan` lebih dari 200 karakter, dibalas **422**
   dengan error pada field `alasan`.
6. **Kepemilikan dan login.** Tugas milik user lain atau tugas yang tidak ada dibalas **404**.
   Tanpa token dibalas **401**.
7. **Riwayat.** `GET /api/tugas/{id}/perpanjangan` dibalas **200** berisi semua perpanjangan
   tugas itu, urut dari `ke = 1`.
8. **Terlihat di frontend.** Halaman Daftar Tugas menampilkan tombol **Perpanjang** dan
   keterangan jumlah perpanjangan (mis. `Diperpanjang 2/3`). Setelah 3 kali, tombolnya
   tidak bisa dipakai lagi.
