<?php

namespace App\Modules\Insight\Deadlines;

use Carbon\CarbonImmutable;

/**
 * Dias úteis para prazos de licitação.
 *
 * Considera fins de semana, feriados nacionais e a Sexta-feira Santa. Feriados
 * estaduais e municipais e pontos facultativos (Carnaval, Corpus Christi)
 * variam por órgão: entram por $extraHolidays.
 */
class BusinessCalendar
{
    /**
     * @param  string[]  $extraHolidays  Datas Y-m-d que também não são dias úteis.
     */
    public function __construct(private array $extraHolidays = []) {}

    public function isBusinessDay(CarbonImmutable $date): bool
    {
        return ! $date->isWeekend()
            && ! in_array($date->format('Y-m-d'), $this->holidays($date->year), true);
    }

    /**
     * Prazo de N dias úteis contado a partir do dia seguinte ao marco inicial
     * (Lei 14.133/2021, art. 183: exclui o dia do começo e inclui o do vencimento).
     */
    public function addBusinessDays(CarbonImmutable $start, int $days): CarbonImmutable
    {
        $date = $start->startOfDay();

        while ($days > 0) {
            $date = $date->addDay();

            if ($this->isBusinessDay($date)) {
                $days--;
            }
        }

        return $date;
    }

    /**
     * Último dia para atos que devem ocorrer N dias úteis antes de uma data,
     * como a impugnação (art. 164: até 3 dias úteis antes da abertura).
     */
    public function subtractBusinessDays(CarbonImmutable $reference, int $days): CarbonImmutable
    {
        $date = $reference->startOfDay();

        while ($days > 0) {
            $date = $date->subDay();

            if ($this->isBusinessDay($date)) {
                $days--;
            }
        }

        return $date;
    }

    /**
     * @return string[]
     */
    public function holidays(int $year): array
    {
        $fixed = ['01-01', '04-21', '05-01', '09-07', '10-12', '11-02', '11-15', '11-20', '12-25'];
        $dates = array_map(fn ($day) => "{$year}-{$day}", $fixed);

        $dates[] = $this->easter($year)->subDays(2)->format('Y-m-d'); // Sexta-feira Santa

        return [...$dates, ...$this->extraHolidays];
    }

    /**
     * Domingo de Páscoa (algoritmo gregoriano anônimo). Evita depender da
     * extensão calendar do PHP, que não vem nas imagens Docker oficiais.
     */
    public function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day);
    }
}
