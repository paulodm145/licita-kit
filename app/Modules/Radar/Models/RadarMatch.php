<?php

namespace App\Modules\Radar\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Edital encontrado por uma busca. Cada edital aparece uma vez por busca.
 */
class RadarMatch extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'radar_search_id', 'control_number', 'title', 'organization', 'uf', 'city', 'modality',
        'estimated_value', 'proposals_open_at', 'proposals_close_at', 'source_url', 'pncp_url',
        'payload', 'notified_at', 'seen_at',
    ];

    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'estimated_value' => 'decimal:2',
            'proposals_open_at' => 'datetime',
            'proposals_close_at' => 'datetime',
            'notified_at' => 'datetime',
            'seen_at' => 'datetime',
        ];
    }

    public function search(): BelongsTo
    {
        return $this->belongsTo(RadarSearch::class, 'radar_search_id');
    }
}
