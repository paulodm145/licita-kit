<?php

namespace App\Modules\Insight\Bidding;

/**
 * Faixa de lance: quanto dá para baixar sem cair no indício de
 * inexequibilidade e sem passar abaixo do próprio custo.
 *
 * Só aritmética, sem IA: os números precisam ser reproduzíveis.
 */
class BidRangeCalculator
{
    /**
     * @param  float|null  $estimatedValue  Valor estimado pela Administração (null se sigiloso).
     * @param  float|null  $threshold  Percentual do edital (0 a 1); null usa o padrão do tipo de objeto.
     * @param  float  $cost  Custo total para executar o lote ou item.
     * @param  float  $minMargin  Margem mínima desejada sobre o custo (0.10 = 10%).
     * @return array<string, mixed>
     */
    public function calculate(
        ?float $estimatedValue,
        ObjectType $type,
        float $cost,
        float $minMargin = 0.0,
        ?float $threshold = null,
        ?float $bid = null,
    ): array {
        $threshold ??= $type->defaultThreshold();
        $legalFloor = $estimatedValue !== null ? round($estimatedValue * $threshold, 2) : null;
        $costFloor = round($cost * (1 + $minMargin), 2);

        // Sem diligência: o menor lance que não fica abaixo de nenhum dos pisos.
        $safeMinimum = $legalFloor !== null ? max($legalFloor, $costFloor) : $costFloor;

        return [
            'estimated_value' => $estimatedValue,
            'threshold' => $threshold,
            'legal_floor' => $legalFloor,
            'cost_floor' => $costFloor,
            'safe_minimum_bid' => round($safeMinimum, 2),
            // Mais agressivo: só o custo. Exige provar exequibilidade se ficar abaixo do piso legal.
            'aggressive_minimum_bid' => $costFloor,
            'needs_exequibility_kit' => $legalFloor !== null && $costFloor < $legalFloor,
            'cost_above_estimate' => $estimatedValue !== null && $costFloor > $estimatedValue,
            'legal_basis' => $type->legalBasis(),
            'bid' => $bid === null ? null : $this->classify($bid, $estimatedValue, $legalFloor, $costFloor),
        ];
    }

    /**
     * @return array{value: float, zone: string, advice: string, percent_of_estimate: ?float}
     */
    public function classify(float $bid, ?float $estimatedValue, ?float $legalFloor, float $costFloor): array
    {
        $zone = match (true) {
            $estimatedValue !== null && $bid > $estimatedValue => BidZone::AboveEstimate,
            $bid < $costFloor => BidZone::Red,
            $legalFloor !== null && $bid < $legalFloor => BidZone::Yellow,
            default => BidZone::Green,
        };

        return [
            'value' => round($bid, 2),
            'zone' => $zone->value,
            'advice' => $zone->advice(),
            'percent_of_estimate' => $estimatedValue ? round($bid / $estimatedValue * 100, 2) : null,
        ];
    }
}
