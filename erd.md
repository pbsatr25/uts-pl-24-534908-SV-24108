# ERD: Perpanjang Tenggat Tugas

Fitur ini menambah satu tabel, `perpanjangan_tenggat`, yang mencatat setiap kali tenggat
sebuah tugas diperpanjang. Tabel `users` dan `tugas` sudah ada sejak UTS dan tidak diubah.

```mermaid
erDiagram
    users ||--o{ tugas : memiliki
    tugas ||--o{ perpanjangan_tenggat : "diperpanjang (maks. 3)"

    users {
        bigint id PK
        string name
        string email UK
    }

    tugas {
        bigint id PK
        bigint user_id FK
        string judul
        date tenggat "nullable"
        string status "belum | proses | selesai"
    }

    perpanjangan_tenggat {
        bigint id PK
        bigint tugas_id FK
        tinyint ke "1..3"
        date tenggat_lama
        date tenggat_baru
        string alasan "maks. 200"
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel `perpanjangan_tenggat`

| Kolom | Tipe | Null | Aturan |
| --- | --- | --- | --- |
| `id` | bigint, PK | tidak | auto increment |
| `tugas_id` | bigint, FK ke `tugas.id` | tidak | `ON DELETE CASCADE`: riwayat ikut terhapus bila tugasnya dihapus |
| `ke` | tinyint unsigned | tidak | urutan perpanjangan untuk tugas itu: 1, 2, atau 3 |
| `tenggat_lama` | date | tidak | tenggat tugas sebelum diperpanjang |
| `tenggat_baru` | date | tidak | tenggat tugas sesudah diperpanjang |
| `alasan` | varchar(200) | tidak | alasan perpanjangan |
| `created_at`, `updated_at` | timestamp | ya | waktu dicatat |

## Relasi

- `users` 1 : N `tugas` (sudah ada).
- `tugas` 1 : N `perpanjangan_tenggat`, paling banyak 3 baris per tugas.
- Pemilik perpanjangan dilihat lewat `tugas.user_id`, jadi tabel ini tidak menyimpan `user_id` sendiri.

## Aturan yang ditegakkan database

| Aturan | Cara |
| --- | --- |
| Perpanjangan selalu milik tugas yang ada | `FOREIGN KEY (tugas_id) REFERENCES tugas(id) ON DELETE CASCADE` |
| Kolom wajib tidak boleh kosong | `NOT NULL` pada `tugas_id`, `ke`, `tenggat_lama`, `tenggat_baru`, `alasan` |
| Urutan perpanjangan tidak boleh dobel | `UNIQUE (tugas_id, ke)` |
| Maksimal 3 perpanjangan per tugas | `CHECK (ke BETWEEN 1 AND 3)` |
| Tenggat baru harus lebih lambat | `CHECK (tenggat_baru > tenggat_lama)` |

Gabungan `UNIQUE (tugas_id, ke)` dan `CHECK (ke BETWEEN 1 AND 3)` menjaga batas 3 kali
tetap berlaku walaupun ada dua permintaan bersamaan: permintaan yang kalah akan ditolak
database, bukan menghasilkan perpanjangan ke-4.

Constraint `CHECK` dipasang untuk MySQL (8.0.16 ke atas menegakkan `CHECK`), yaitu basis
data di Docker Compose. Tes otomatis memakai SQLite in-memory, yang tidak mendukung
penambahan `CHECK` lewat `ALTER TABLE`; di sana batas tersebut diuji lewat validasi aplikasi.

## Aturan yang ditegakkan aplikasi (tidak bisa oleh database)

- Jarak maksimal 7 hari dari tenggat lama (bergantung pada nilai baris lain).
- Tugas harus berstatus selain `selesai` dan memiliki tenggat (bergantung pada tabel `tugas`).
- Hanya pemilik tugas yang boleh memperpanjang (bergantung pada user yang login).
