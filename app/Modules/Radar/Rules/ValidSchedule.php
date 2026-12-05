<?php

namespace App\Modules\Radar\Rules;

use App\Modules\Radar\Models\RadarSearch;
use Closure;
use Cron\CronExpression;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Expressão cron válida e não mais frequente que o mínimo configurado.
 */
class ValidSchedule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! CronExpression::isValidExpression($value)) {
            $fail('A agenda precisa ser uma expressão cron válida, por exemplo "0 8,14 * * 1-5".');

            return;
        }

        $minimum = (int) config('radar.min_interval_minutes');

        if (RadarSearch::shortestIntervalMinutes($value) < $minimum) {
            $fail("A busca não pode rodar com intervalo menor que {$minimum} minutos.");
        }
    }
}
