import { describe, expect, it } from 'vitest'
import { formatTanggal, hitungRingkasan, LABEL_STATUS, tambahHari } from '../format'

describe('format', () => {
  it('menambah hari pada tanggal ISO, termasuk melewati akhir bulan dan tahun', () => {
    expect(tambahHari('2026-12-10', 7)).toBe('2026-12-17')
    expect(tambahHari('2026-11-28', 7)).toBe('2026-12-05')
    expect(tambahHari('2026-12-29', 7)).toBe('2027-01-05')
  })

  it('memformat tanggal ISO menjadi tanggal Indonesia', () => {
    expect(formatTanggal('2026-10-25')).toBe('25 Okt 2026')
    expect(formatTanggal(null)).toBe('-')
  })

  it('menghitung jumlah tugas per status', () => {
    const daftar = [{ status: 'belum' }, { status: 'belum' }, { status: 'proses' }, { status: 'selesai' }]

    expect(hitungRingkasan(daftar)).toEqual({ semua: 4, belum: 2, proses: 1, selesai: 1 })
    expect(hitungRingkasan([])).toEqual({ semua: 0, belum: 0, proses: 0, selesai: 0 })
  })

  it('punya label untuk setiap status yang diterima API', () => {
    expect(LABEL_STATUS).toEqual({ belum: 'Belum', proses: 'Proses', selesai: 'Selesai' })
  })
})
