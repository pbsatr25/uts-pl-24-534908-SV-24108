<?php

namespace Tests\Feature\Api;

use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Acceptance criteria fitur Perpanjang Tenggat (lihat PRD.md).
 * Nomor AC pada nama tes merujuk ke nomor acceptance criteria di PRD.
 */
class PerpanjanganTenggatTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * Tugas contoh PRD: tenggat 2026-12-10, status belum.
     *
     * @param  array<string, mixed>  $atribut
     */
    private function buatTugas(?User $pemilik = null, array $atribut = []): Tugas
    {
        return ($pemilik ?? $this->user)->tugas()->create(array_merge([
            'judul' => 'Laporan praktikum',
            'prioritas' => 'tinggi',
            'status' => 'belum',
            'tenggat' => '2026-12-10',
        ], $atribut));
    }

    private function perpanjang(Tugas $tugas, string $tenggatBaru, ?string $alasan = 'Menunggu data dari dosen')
    {
        return $this->postJson("/api/tugas/{$tugas->id}/perpanjangan", array_filter([
            'tenggat_baru' => $tenggatBaru,
            'alasan' => $alasan,
        ], fn ($nilai) => $nilai !== null));
    }

    public function test_ac1_perpanjangan_berhasil_dibalas_201_dan_tenggat_tugas_ikut_berubah(): void
    {
        $tugas = $this->buatTugas();
        Sanctum::actingAs($this->user);

        $this->perpanjang($tugas, '2026-12-15')
            ->assertCreated()
            ->assertJsonPath('data.ke', 1)
            ->assertJsonPath('data.tenggat_lama', '2026-12-10')
            ->assertJsonPath('data.tenggat_baru', '2026-12-15')
            ->assertJsonPath('data.alasan', 'Menunggu data dari dosen');

        $this->assertSame('2026-12-15', $tugas->fresh()->tenggat->toDateString());
        $this->assertDatabaseCount('perpanjangan_tenggat', 1);
    }

    public function test_ac2_perpanjangan_ke_4_ditolak_422_dan_tenggat_tidak_berubah(): void
    {
        $tugas = $this->buatTugas();
        Sanctum::actingAs($this->user);

        $this->perpanjang($tugas, '2026-12-12')->assertCreated()->assertJsonPath('data.ke', 1);
        $this->perpanjang($tugas, '2026-12-14')->assertCreated()->assertJsonPath('data.ke', 2);
        $this->perpanjang($tugas, '2026-12-16')->assertCreated()->assertJsonPath('data.ke', 3);

        $this->perpanjang($tugas, '2026-12-18')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tugas']);

        $this->assertSame('2026-12-16', $tugas->fresh()->tenggat->toDateString());
        $this->assertDatabaseCount('perpanjangan_tenggat', 3);
    }

    public function test_ac3_tepat_7_hari_dari_tenggat_lama_masih_diterima(): void
    {
        $tugas = $this->buatTugas();
        Sanctum::actingAs($this->user);

        $this->perpanjang($tugas, '2026-12-17')->assertCreated();
    }

    public function test_ac3_lebih_dari_7_hari_atau_tidak_lebih_lambat_dari_tenggat_lama_ditolak_422(): void
    {
        $tugas = $this->buatTugas();
        Sanctum::actingAs($this->user);

        foreach (['2026-12-18', '2026-12-10', '2026-12-09'] as $tenggatBaru) {
            $this->perpanjang($tugas, $tenggatBaru)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['tenggat_baru']);
        }

        $this->assertSame('2026-12-10', $tugas->fresh()->tenggat->toDateString());
        $this->assertDatabaseCount('perpanjangan_tenggat', 0);
    }

    public function test_ac4_tugas_selesai_atau_tanpa_tenggat_ditolak_422(): void
    {
        $selesai = $this->buatTugas(null, ['status' => 'selesai']);
        $tanpaTenggat = $this->buatTugas(null, ['tenggat' => null]);
        Sanctum::actingAs($this->user);

        $this->perpanjang($selesai, '2026-12-15')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tugas']);

        $this->perpanjang($tanpaTenggat, '2026-12-15')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tugas']);

        $this->assertDatabaseCount('perpanjangan_tenggat', 0);
    }

    public function test_ac5_alasan_wajib_dan_maksimal_200_karakter(): void
    {
        $tugas = $this->buatTugas();
        Sanctum::actingAs($this->user);

        $this->perpanjang($tugas, '2026-12-15', null)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['alasan']);

        $this->perpanjang($tugas, '2026-12-15', str_repeat('a', 201))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['alasan']);

        $this->assertDatabaseCount('perpanjangan_tenggat', 0);
    }

    public function test_ac6_tugas_milik_user_lain_atau_tidak_ada_dibalas_404(): void
    {
        $milikOrangLain = $this->buatTugas(User::factory()->create());
        Sanctum::actingAs($this->user);

        $this->perpanjang($milikOrangLain, '2026-12-15')->assertNotFound();
        $this->getJson("/api/tugas/{$milikOrangLain->id}/perpanjangan")->assertNotFound();
        $this->postJson('/api/tugas/999999/perpanjangan', [
            'tenggat_baru' => '2026-12-15',
            'alasan' => 'Menunggu data dari dosen',
        ])->assertNotFound();

        $this->assertSame('2026-12-10', $milikOrangLain->fresh()->tenggat->toDateString());
        $this->assertDatabaseCount('perpanjangan_tenggat', 0);
    }

    public function test_ac6_tanpa_token_dibalas_401(): void
    {
        $tugas = $this->buatTugas();

        $this->perpanjang($tugas, '2026-12-15')->assertUnauthorized();
        $this->getJson("/api/tugas/{$tugas->id}/perpanjangan")->assertUnauthorized();
    }

    public function test_ac7_riwayat_perpanjangan_dibalas_200_urut_dari_yang_pertama(): void
    {
        $tugas = $this->buatTugas();
        Sanctum::actingAs($this->user);

        $this->perpanjang($tugas, '2026-12-13', 'Alasan pertama')->assertCreated();
        $this->perpanjang($tugas, '2026-12-20', 'Alasan kedua')->assertCreated();

        $this->getJson("/api/tugas/{$tugas->id}/perpanjangan")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.ke', 1)
            ->assertJsonPath('data.0.tenggat_lama', '2026-12-10')
            ->assertJsonPath('data.0.tenggat_baru', '2026-12-13')
            ->assertJsonPath('data.0.alasan', 'Alasan pertama')
            ->assertJsonPath('data.1.ke', 2)
            ->assertJsonPath('data.1.tenggat_lama', '2026-12-13')
            ->assertJsonPath('data.1.tenggat_baru', '2026-12-20');
    }

    public function test_ac8_data_tugas_memuat_jumlah_perpanjangan_untuk_frontend(): void
    {
        $tugas = $this->buatTugas();
        Sanctum::actingAs($this->user);

        $this->perpanjang($tugas, '2026-12-12')->assertCreated();
        $this->perpanjang($tugas, '2026-12-14')->assertCreated();

        $this->getJson('/api/tugas')
            ->assertOk()
            ->assertJsonPath('data.0.jumlah_perpanjangan', 2);

        $this->getJson("/api/tugas/{$tugas->id}")
            ->assertOk()
            ->assertJsonPath('data.jumlah_perpanjangan', 2);
    }
}
