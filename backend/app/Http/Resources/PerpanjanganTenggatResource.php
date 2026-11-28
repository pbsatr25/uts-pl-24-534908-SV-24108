<?php

namespace App\Http\Resources;

use App\Models\PerpanjanganTenggat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PerpanjanganTenggat
 */
class PerpanjanganTenggatResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ke' => $this->ke,
            'tenggat_lama' => $this->tenggat_lama->toDateString(),
            'tenggat_baru' => $this->tenggat_baru->toDateString(),
            'alasan' => $this->alasan,
            'dibuat_pada' => $this->created_at?->toIso8601String(),
        ];
    }
}
