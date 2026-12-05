<?php

namespace App\Modules\Insight\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Insight\Bidding\BidRangeCalculator;
use App\Modules\Insight\Bidding\ObjectType;
use App\Modules\Insight\Deadlines\BiddingDeadlines;
use App\Modules\Insight\Deadlines\BusinessCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Calculadoras do Insight. Não usam IA: cálculo reproduzível a partir da lei
 * e dos números do edital.
 */
class BiddingToolsController extends Controller
{
    private const DISCLAIMER = 'Apoio à decisão. Confira o edital: o critério dele prevalece, e isto não substitui orientação jurídica.';

    public function bidRange(Request $request, BidRangeCalculator $calculator): JsonResponse
    {
        $data = $request->validate([
            'estimated_value' => ['nullable', 'numeric', 'gt:0'],
            'object_type' => ['required', Rule::enum(ObjectType::class)],
            'threshold_percent' => ['nullable', 'numeric', 'gt:0', 'lt:100'],
            'cost' => ['required', 'numeric', 'gt:0'],
            'min_margin_percent' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'bid' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $result = $calculator->calculate(
            estimatedValue: isset($data['estimated_value']) ? (float) $data['estimated_value'] : null,
            type: ObjectType::from($data['object_type']),
            cost: (float) $data['cost'],
            minMargin: ((float) ($data['min_margin_percent'] ?? 0)) / 100,
            threshold: isset($data['threshold_percent']) ? (float) $data['threshold_percent'] / 100 : null,
            bid: isset($data['bid']) ? (float) $data['bid'] : null,
        );

        return response()->json([...$result, 'disclaimer' => self::DISCLAIMER]);
    }

    public function deadlines(Request $request): JsonResponse
    {
        $data = $request->validate([
            'opening_date' => ['nullable', 'date'],
            'decision_date' => ['nullable', 'date'],
            'appeal_published_at' => ['nullable', 'date'],
            'extra_holidays' => ['sometimes', 'array', 'max:30'],
            'extra_holidays.*' => ['date_format:Y-m-d'],
        ]);

        abort_if(empty($data['opening_date']) && empty($data['decision_date']), 422, 'Informe opening_date ou decision_date.');

        $deadlines = new BiddingDeadlines(new BusinessCalendar($data['extra_holidays'] ?? []));
        $date = fn (?string $value) => $value ? CarbonImmutable::parse($value) : null;

        $result = [];

        if ($opening = $date($data['opening_date'] ?? null)) {
            $result += $deadlines->forOpening($opening);
        }

        if ($decision = $date($data['decision_date'] ?? null)) {
            $result += $deadlines->forAppeal($decision, $date($data['appeal_published_at'] ?? null));
        }

        return response()->json([
            'deadlines' => $result,
            'note' => 'Considera fins de semana, feriados nacionais e Sexta-feira Santa. Informe feriados locais e pontos facultativos do órgão em extra_holidays.',
            'disclaimer' => self::DISCLAIMER,
        ]);
    }
}
