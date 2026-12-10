<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat perpanjangan tenggat tugas. Lihat erd.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perpanjangan_tenggat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_id')->constrained('tugas')->cascadeOnDelete();
            $table->unsignedTinyInteger('ke');
            $table->date('tenggat_lama');
            $table->date('tenggat_baru');
            $table->string('alasan', 200);
            $table->timestamps();

            // Urutan perpanjangan untuk satu tugas tidak boleh dobel (1, 2, 3).
            $table->unique(['tugas_id', 'ke']);
        });

        // SQLite (dipakai tes) tidak bisa menambah CHECK lewat ALTER TABLE; di sana aturan
        // ini dijaga validasi aplikasi. MySQL di Docker Compose menegakkannya di database.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE perpanjangan_tenggat ADD CONSTRAINT perpanjangan_ke_maks_3 CHECK (ke BETWEEN 1 AND 3)');
            DB::statement('ALTER TABLE perpanjangan_tenggat ADD CONSTRAINT perpanjangan_tenggat_maju CHECK (tenggat_baru > tenggat_lama)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('perpanjangan_tenggat');
    }
};
