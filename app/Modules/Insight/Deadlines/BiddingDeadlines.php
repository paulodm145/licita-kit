<?php

namespace App\Modules\Insight\Deadlines;

use Carbon\CarbonImmutable;

/**
 * Prazos da Lei 14.133/2021 que o licitante não pode perder.
 */
class BiddingDeadlines
{
    public function __construct(private BusinessCalendar $calendar) {}

    /**
     * @return array<string, array{date: string, basis: string}>
     */
    public function forOpening(CarbonImmutable $openingDate): array
    {
        $lastDay = $this->calendar->subtractBusinessDays($openingDate, 3);

        return [
            'impugnation_or_clarification' => [
                'date' => $lastDay->format('Y-m-d'),
                'basis' => 'Art. 164: impugnação e pedido de esclarecimento até 3 dias úteis antes da abertura.',
            ],
        ];
    }

    /**
     * @param  CarbonImmutable  $decisionDate  Intimação ou lavratura da ata do julgamento/habilitação.
     * @return array<string, array{date: string, basis: string}>
     */
    public function forAppeal(CarbonImmutable $decisionDate, ?CarbonImmutable $appealPublishedAt = null): array
    {
        $deadlines = [
            'appeal_intent' => [
                'date' => $decisionDate->format('Y-m-d'),
                'basis' => 'Art. 165, § 1º, I: a intenção de recorrer é manifestada imediatamente na sessão, sob pena de preclusão.',
            ],
            'appeal_reasons' => [
                'date' => $this->calendar->addBusinessDays($decisionDate, 3)->format('Y-m-d'),
                'basis' => 'Art. 165, I: razões do recurso em 3 dias úteis da intimação ou da lavratura da ata.',
            ],
        ];

        if ($appealPublishedAt !== null) {
            $deadlines['counter_reasons'] = [
                'date' => $this->calendar->addBusinessDays($appealPublishedAt, 3)->format('Y-m-d'),
                'basis' => 'Art. 165, § 4º: contrarrazões em 3 dias úteis da intimação ou divulgação do recurso.',
            ];
        }

        return $deadlines;
    }
}
