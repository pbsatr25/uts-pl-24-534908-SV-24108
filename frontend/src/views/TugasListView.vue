<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { errorValidasi, pesanError, tugasApi } from '@/lib/api'
import { formatTanggal, hitungRingkasan, LABEL_PRIORITAS, LABEL_STATUS, tambahHari } from '@/lib/format'
import { ambilNotifikasi } from '@/lib/notifikasi'

const FILTER = [
  { nilai: 'semua', label: 'Semua' },
  { nilai: 'belum', label: 'Belum' },
  { nilai: 'proses', label: 'Proses' },
  { nilai: 'selesai', label: 'Selesai' },
]

const daftar = ref([])
const filter = ref('semua')
const memuat = ref(true)
const galat = ref('')
const info = ref(ambilNotifikasi())
const idDiproses = ref(null)

// Batas yang sama dengan backend (PRD.md). Backend tetap penentu akhirnya; angka di sini
// hanya untuk petunjuk dan menonaktifkan tombol.
const MAKS_PERPANJANGAN = 3
const MAKS_HARI = 7
const idPerpanjang = ref(null)
const formPerpanjang = ref({ tenggat_baru: '', alasan: '' })
const errorsPerpanjang = ref({})

const ringkasan = computed(() => hitungRingkasan(daftar.value))
const tampil = computed(() =>
  filter.value === 'semua' ? daftar.value : daftar.value.filter((t) => t.status === filter.value),
)

async function muat() {
  memuat.value = true
  galat.value = ''
  try {
    daftar.value = await tugasApi.daftar()
  } catch (error) {
    galat.value = pesanError(error, 'Gagal memuat daftar tugas.')
  } finally {
    memuat.value = false
  }
}

async function tandaiSelesai(tugas) {
  idDiproses.value = tugas.id
  try {
    await tugasApi.ubahStatus(tugas.id, 'selesai')
    info.value = { teks: `"${tugas.judul}" ditandai selesai.`, jenis: 'sukses' }
    await muat()
  } catch (error) {
    info.value = { teks: pesanError(error, 'Gagal mengubah status.'), jenis: 'error' }
  } finally {
    idDiproses.value = null
  }
}

async function hapus(tugas) {
  if (!window.confirm(`Hapus tugas "${tugas.judul}"? Tindakan ini tidak bisa dibatalkan.`)) {
    return
  }
  idDiproses.value = tugas.id
  try {
    const hasil = await tugasApi.hapus(tugas.id)
    daftar.value = daftar.value.filter((t) => t.id !== tugas.id)
    info.value = { teks: hasil.message, jenis: 'sukses' }
  } catch (error) {
    info.value = { teks: pesanError(error, 'Gagal menghapus tugas.'), jenis: 'error' }
  } finally {
    idDiproses.value = null
  }
}

function bukaPerpanjang(tugas) {
  idPerpanjang.value = tugas.id
  formPerpanjang.value = { tenggat_baru: '', alasan: '' }
  errorsPerpanjang.value = {}
}

async function simpanPerpanjang(tugas) {
  idDiproses.value = tugas.id
  errorsPerpanjang.value = {}
  try {
    const hasil = await tugasApi.perpanjang(tugas.id, formPerpanjang.value)
    info.value = {
      teks: `Tenggat "${tugas.judul}" diperpanjang ke ${formatTanggal(hasil.data.tenggat_baru)} (perpanjangan ${hasil.data.ke}/${MAKS_PERPANJANGAN}).`,
      jenis: 'sukses',
    }
    idPerpanjang.value = null
    await muat()
  } catch (error) {
    errorsPerpanjang.value = errorValidasi(error)
    if (Object.keys(errorsPerpanjang.value).length === 0) {
      info.value = { teks: pesanError(error, 'Gagal memperpanjang tenggat.'), jenis: 'error' }
    }
  } finally {
    idDiproses.value = null
  }
}

onMounted(muat)
</script>

<template>
  <section>
    <div class="judul-halaman">
      <div>
        <h1>Daftar Tugas</h1>
        <p class="teks-redup">Tugas yang belum selesai dan tenggatnya paling dekat tampil di atas.</p>
      </div>
      <RouterLink :to="{ name: 'tugas-tambah' }" class="btn btn--primary">+ Tambah Tugas</RouterLink>
    </div>

    <p v-if="info" class="alert" :class="`alert--${info.jenis}`" role="status">
      {{ info.teks }}
      <button type="button" class="alert__tutup" aria-label="Tutup" @click="info = null">×</button>
    </p>

    <div class="tab-filter" role="tablist">
      <button
        v-for="f in FILTER"
        :key="f.nilai"
        type="button"
        role="tab"
        class="tab-filter__item"
        :class="{ 'is-aktif': filter === f.nilai }"
        :aria-selected="filter === f.nilai"
        @click="filter = f.nilai"
      >
        {{ f.label }} <span class="tab-filter__jumlah">{{ ringkasan[f.nilai] }}</span>
      </button>
    </div>

    <p v-if="memuat" class="kartu kosong">Memuat daftar tugas…</p>
    <p v-else-if="galat" class="alert alert--error">
      {{ galat }}
      <button type="button" class="btn btn--ghost" @click="muat">Coba lagi</button>
    </p>
    <p v-else-if="tampil.length === 0" class="kartu kosong">
      {{ filter === 'semua' ? 'Belum ada tugas. Tambahkan tugas pertama kamu.' : 'Tidak ada tugas dengan status ini.' }}
    </p>

    <div v-else class="kartu tabel-wadah">
      <table class="tabel">
        <thead>
          <tr>
            <th>Tugas</th>
            <th>Prioritas</th>
            <th>Tenggat</th>
            <th>Status</th>
            <th class="kanan">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="tugas in tampil" :key="tugas.id">
          <tr :class="{ 'is-selesai': tugas.status === 'selesai' }">
            <td>
              <strong class="tugas__judul">{{ tugas.judul }}</strong>
              <p v-if="tugas.deskripsi" class="teks-redup kecil">{{ tugas.deskripsi }}</p>
            </td>
            <td>
              <span class="badge" :class="`badge--${tugas.prioritas}`">{{ LABEL_PRIORITAS[tugas.prioritas] }}</span>
            </td>
            <td class="nowrap">
              {{ formatTanggal(tugas.tenggat) }}
              <span v-if="tugas.terlambat" class="badge badge--terlambat">Terlambat</span>
              <span v-if="tugas.jumlah_perpanjangan > 0" class="badge badge--perpanjang">
                Diperpanjang {{ tugas.jumlah_perpanjangan }}/{{ MAKS_PERPANJANGAN }}
              </span>
            </td>
            <td>
              <span class="badge" :class="`badge--${tugas.status}`">{{ LABEL_STATUS[tugas.status] }}</span>
            </td>
            <td class="kanan nowrap">
              <button
                v-if="tugas.status !== 'selesai'"
                type="button"
                class="btn btn--kecil btn--sukses"
                :disabled="idDiproses === tugas.id"
                @click="tandaiSelesai(tugas)"
              >
                Selesai
              </button>
              <button
                v-if="tugas.status !== 'selesai' && tugas.tenggat"
                type="button"
                class="btn btn--kecil"
                :disabled="idDiproses === tugas.id || tugas.jumlah_perpanjangan >= MAKS_PERPANJANGAN"
                :title="
                  tugas.jumlah_perpanjangan >= MAKS_PERPANJANGAN
                    ? `Sudah diperpanjang ${MAKS_PERPANJANGAN} kali`
                    : 'Perpanjang tenggat'
                "
                @click="bukaPerpanjang(tugas)"
              >
                Perpanjang
              </button>
              <RouterLink :to="{ name: 'tugas-ubah', params: { id: tugas.id } }" class="btn btn--kecil">Ubah</RouterLink>
              <button
                type="button"
                class="btn btn--kecil btn--bahaya"
                :disabled="idDiproses === tugas.id"
                @click="hapus(tugas)"
              >
                Hapus
              </button>
            </td>
          </tr>
          <tr v-if="idPerpanjang === tugas.id" class="baris-perpanjang">
            <td colspan="5">
              <form @submit.prevent="simpanPerpanjang(tugas)">
                <p class="teks-redup kecil">
                  Tenggat sekarang <strong>{{ formatTanggal(tugas.tenggat) }}</strong>. Tenggat baru harus
                  setelahnya dan paling lambat
                  <strong>{{ formatTanggal(tambahHari(tugas.tenggat, MAKS_HARI)) }}</strong>. Sisa
                  {{ MAKS_PERPANJANGAN - tugas.jumlah_perpanjangan }} kali perpanjangan.
                </p>
                <div class="field-baris">
                  <label class="field">
                    <span class="field__label">Tenggat baru <span class="wajib">*</span></span>
                    <input
                      v-model="formPerpanjang.tenggat_baru"
                      type="date"
                      name="tenggat_baru"
                      :class="{ 'is-invalid': errorsPerpanjang.tenggat_baru }"
                    />
                    <small v-if="errorsPerpanjang.tenggat_baru" class="field__error">
                      {{ errorsPerpanjang.tenggat_baru[0] }}
                    </small>
                  </label>
                  <label class="field">
                    <span class="field__label">Alasan <span class="wajib">*</span></span>
                    <input
                      v-model.trim="formPerpanjang.alasan"
                      type="text"
                      name="alasan"
                      :class="{ 'is-invalid': errorsPerpanjang.alasan }"
                    />
                    <small v-if="errorsPerpanjang.alasan" class="field__error">{{ errorsPerpanjang.alasan[0] }}</small>
                  </label>
                </div>
                <p v-if="errorsPerpanjang.tugas" class="field__error">{{ errorsPerpanjang.tugas[0] }}</p>
                <div class="aksi-form">
                  <button type="button" class="btn btn--ghost" @click="idPerpanjang = null">Batal</button>
                  <button type="submit" class="btn btn--primary" :disabled="idDiproses === tugas.id">
                    Simpan Perpanjangan
                  </button>
                </div>
              </form>
            </td>
          </tr>
          </template>
        </tbody>
      </table>
    </div>
  </section>
</template>
