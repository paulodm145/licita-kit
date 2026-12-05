<?php

namespace App\Modules\Radar\Models;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Cron\CronExpression;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Busca de editais salva, com filtros e agenda (expressão cron).
 */
class RadarSearch extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'name', 'keywords', 'excluded_keywords', 'ufs', 'municipality_codes', 'modalities',
        'min_value', 'max_value', 'lookahead_days', 'schedule', 'notify', 'active',
    ];

    protected $attributes = [
        'keywords' => '[]',
        'excluded_keywords' => '[]',
        'ufs' => '[]',
        'municipality_codes' => '[]',
        'lookahead_days' => 30,
        'notify' => true,
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'excluded_keywords' => 'array',
            'ufs' => 'array',
            'municipality_codes' => 'array',
            'modalities' => 'array',
            'min_value' => 'decimal:2',
            'max_value' => 'decimal:2',
            'notify' => 'boolean',
            'active' => 'boolean',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $search): void {
            if ($search->isDirty(['schedule', 'active']) || $search->next_run_at === null) {
                $search->next_run_at = $search->active ? $search->nextRunAfter(now()) : null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(RadarMatch::class);
    }

    public function nextRunAfter(CarbonInterface $moment): CarbonImmutable
    {
        $timezone = config('radar.timezone');
        $next = (new CronExpression($this->schedule))
            ->getNextRunDate($moment->copy()->setTimezone($timezone)->toDateTime(), 0, false, $timezone);

        return CarbonImmutable::instance($next)->utc();
    }

    /**
     * Menor intervalo, em minutos, entre duas execuções da expressão cron.
     */
    public static function shortestIntervalMinutes(string $schedule, int $samples = 48): int
    {
        $cron = new CronExpression($schedule);
        $timezone = config('radar.timezone');
        $runs = $cron->getMultipleRunDates($samples, 'now', false, false, $timezone);
        $shortest = PHP_INT_MAX;

        for ($i = 1; $i < count($runs); $i++) {
            $shortest = min($shortest, intdiv($runs[$i]->getTimestamp() - $runs[$i - 1]->getTimestamp(), 60));
        }

        return $shortest;
    }
}
