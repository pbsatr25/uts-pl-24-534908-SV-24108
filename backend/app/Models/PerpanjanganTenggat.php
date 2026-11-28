<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kali perpanjangan tenggat sebuah tugas.
 */
class PerpanjanganTenggat extends Model
{
    protected $table = 'perpanjangan_tenggat';

    /**
     * tugas_id sengaja tidak fillable: perpanjangan selalu dibuat lewat relasi tugasnya.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ke',
        'tenggat_lama',
        'tenggat_baru',
        'alasan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ke' => 'integer',
            'tenggat_lama' => 'date',
            'tenggat_baru' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Tugas, $this>
     */
    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class);
    }
}
