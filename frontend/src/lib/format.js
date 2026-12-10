export const LABEL_STATUS = {
  belum: 'Belum',
  proses: 'Proses',
  selesai: 'Selesai',
}

export const LABEL_PRIORITAS = {
  rendah: 'Rendah',
  sedang: 'Sedang',
  tinggi: 'Tinggi',
}

/** '2026-10-25' -> '25 Okt 2026'. Tanggal dibaca sebagai tanggal lokal, bukan UTC. */
export function formatTanggal(iso) {
  if (!iso) {
    return '-'
  }
  const [tahun, bulan, hari] = iso.split('-').map(Number)
  return new Date(tahun, bulan - 1, hari).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
}

/** '2026-12-10' + 7 hari -> '2026-12-17'. Dihitung sebagai tanggal lokal, bukan UTC. */
export function tambahHari(iso, jumlah) {
  const [tahun, bulan, hari] = iso.split('-').map(Number)
  const tanggal = new Date(tahun, bulan - 1, hari + jumlah)
  const dua = (n) => String(n).padStart(2, '0')
  return `${tanggal.getFullYear()}-${dua(tanggal.getMonth() + 1)}-${dua(tanggal.getDate())}`
}

/** Jumlah tugas per status untuk kartu ringkasan dan tab filter. */
export function hitungRingkasan(daftar) {
  const ringkasan = { semua: daftar.length, belum: 0, proses: 0, selesai: 0 }
  for (const tugas of daftar) {
    ringkasan[tugas.status] += 1
  }
  return ringkasan
}
