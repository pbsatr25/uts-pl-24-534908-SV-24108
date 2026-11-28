<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PerpanjanganTenggatResource;
use App\Models\Tugas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Perpanjang tenggat tugas (lihat PRD.md dan openapi.yaml).
 */
class PerpanjanganTenggatController extends Controller
{
    /** Batas perpanjangan per tugas. Database ikut menjaganya lewat CHECK (ke BETWEEN 1 AND 3). */
    public const MAKS_PERPANJANGAN = 3;

    /** Jarak terjauh tenggat baru dari tenggat lama. */
    public const MAKS_HARI = 7;

    public function index(Request $request, string $tugas): AnonymousResourceCollection
    {
        return PerpanjanganTenggatResource::collection($this->milikUser($request, $tugas)->perpanjangan);
    }

    public function store(Request $request, string $tugas): JsonResponse
    {
        // Kepemilikan dicek lebih dulu: tugas milik user lain dibalas 404, apa pun isi permintaannya.
        $tugas = $this->milikUser($request, $tugas);

        $data = $request->validate([
            'tenggat_baru' => ['required', 'date_format:Y-m-d'],
            'alasan' => ['required', 'string', 'max:200'],
        ], [
            'tenggat_baru.required' => 'Tenggat baru wajib diisi.',
            'tenggat_baru.date_format' => 'Tenggat baru harus berupa tanggal (YYYY-MM-DD).',
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.max' => 'Alasan maksimal 200 karakter.',
        ]);

        // Baris tugas dikunci selama transaksi, supaya dua permintaan bersamaan tidak sama-sama
        // menghitung dirinya sebagai perpanjangan ke-3.
        $perpanjangan = DB::transaction(function () use ($tugas, $data) {
            $tugas = Tugas::query()->whereKey($tugas->id)->lockForUpdate()->firstOrFail();

            $this->pastikanBisaDiperpanjang($tugas);

            $tenggatLama = $tugas->tenggat;
            $tenggatBaru = Carbon::parse($data['tenggat_baru'])->startOfDay();
            $this->pastikanTenggatBaruValid($tenggatLama, $tenggatBaru);

            $perpanjangan = $tugas->perpanjangan()->create([
                'ke' => $tugas->perpanjangan()->count() + 1,
                'tenggat_lama' => $tenggatLama,
                'tenggat_baru' => $tenggatBaru,
                'alasan' => $data['alasan'],
            ]);

            $tugas->update(['tenggat' => $tenggatBaru]);

            return $perpanjangan;
        });

        Log::info('Tenggat tugas diperpanjang', [
            'event' => 'tugas.diperpanjang',
            'user_id' => $request->user()->id,
            'aksi' => 'memperpanjang tenggat',
            'tugas_id' => $tugas->id,
            'ke' => $perpanjangan->ke,
        ]);

        return (new PerpanjanganTenggatResource($perpanjangan))
            ->additional(['message' => 'Tenggat berhasil diperpanjang.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Aturan tentang tugasnya sendiri; error-nya pada field "tugas".
     */
    private function pastikanBisaDiperpanjang(Tugas $tugas): void
    {
        $pesan = match (true) {
            $tugas->status === 'selesai' => 'Tugas yang sudah selesai tidak bisa diperpanjang.',
            $tugas->tenggat === null => 'Tugas tanpa tenggat tidak bisa diperpanjang.',
            $tugas->perpanjangan()->count() >= self::MAKS_PERPANJANGAN => 'Tenggat tugas ini sudah diperpanjang '.self::MAKS_PERPANJANGAN.' kali.',
            default => null,
        };

        if ($pesan !== null) {
            throw ValidationException::withMessages(['tugas' => $pesan]);
        }
    }

    /**
     * Tenggat baru harus lebih lambat dari tenggat lama dan paling jauh MAKS_HARI darinya.
     */
    private function pastikanTenggatBaruValid(Carbon $tenggatLama, Carbon $tenggatBaru): void
    {
        $batas = $tenggatLama->copy()->addDays(self::MAKS_HARI);

        $pesan = match (true) {
            $tenggatBaru->lte($tenggatLama) => 'Tenggat baru harus setelah tenggat lama ('.$tenggatLama->toDateString().').',
            $tenggatBaru->gt($batas) => 'Tenggat baru paling lambat '.$batas->toDateString().' ('.self::MAKS_HARI.' hari setelah tenggat lama).',
            default => null,
        };

        if ($pesan !== null) {
            throw ValidationException::withMessages(['tenggat_baru' => $pesan]);
        }
    }

    private function milikUser(Request $request, string $id): Tugas
    {
        return $request->user()->tugas()->findOrFail($id);
    }
}
