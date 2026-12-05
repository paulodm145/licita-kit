<?php

namespace App\Modules\Radar;

use App\Modules\Radar\Models\RadarSearch;
use App\Modules\Radar\Pncp\PncpProcurement;
use Illuminate\Support\Str;

/**
 * Filtros que a API do PNCP não oferece: palavras-chave, exclusões, valor e
 * município. Comparação sem acento e sem diferenciar maiúsculas.
 */
class RadarMatcher
{
    public function matches(RadarSearch $search, PncpProcurement $procurement): bool
    {
        $text = $this->normalize($procurement->searchableText());

        return $this->hasAnyKeyword($text, $search->keywords ?? [])
            && ! $this->hasExcludedKeyword($text, $search->excluded_keywords ?? [])
            && $this->withinValue($search, $procurement->estimatedValue)
            && $this->inLocation($search, $procurement);
    }

    public function normalize(string $text): string
    {
        return Str::of($text)->ascii()->lower()->squish()->toString();
    }

    /**
     * Sem palavras-chave, tudo passa. Com elas, basta uma estar no texto.
     *
     * @param  string[]  $keywords
     */
    private function hasAnyKeyword(string $text, array $keywords): bool
    {
        $keywords = array_filter(array_map(fn ($k) => $this->normalize((string) $k), $keywords));

        if ($keywords === []) {
            return true;
        }

        foreach ($keywords as $keyword) {
            if (str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string[]  $excluded
     */
    private function hasExcludedKeyword(string $text, array $excluded): bool
    {
        foreach ($excluded as $keyword) {
            $keyword = $this->normalize((string) $keyword);

            if ($keyword !== '' && str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Edital sem valor estimado (orçamento sigiloso) passa no filtro: melhor
     * avisar e deixar o usuário decidir do que esconder uma oportunidade.
     */
    private function withinValue(RadarSearch $search, ?float $value): bool
    {
        if ($value === null) {
            return true;
        }

        if ($search->min_value !== null && $value < (float) $search->min_value) {
            return false;
        }

        return $search->max_value === null || $value <= (float) $search->max_value;
    }

    private function inLocation(RadarSearch $search, PncpProcurement $procurement): bool
    {
        $codes = array_map('strval', $search->municipality_codes ?? []);

        if ($codes !== []) {
            return in_array((string) $procurement->ibgeCode, $codes, true);
        }

        $ufs = array_map('strtoupper', $search->ufs ?? []);

        return $ufs === [] || in_array(strtoupper((string) $procurement->uf), $ufs, true);
    }
}
