<?php

namespace Tests\Unit\Modules\Radar;

use App\Modules\Radar\Models\RadarSearch;
use App\Modules\Radar\Pncp\PncpProcurement;
use App\Modules\Radar\RadarMatcher;
use Tests\Fixtures\PncpFixtures;
use Tests\TestCase;

class RadarMatcherTest extends TestCase
{
    private function search(array $attributes): RadarSearch
    {
        return (new RadarSearch)->forceFill(array_merge([
            'keywords' => [], 'excluded_keywords' => [], 'ufs' => [], 'municipality_codes' => [],
            'min_value' => null, 'max_value' => null,
        ], $attributes));
    }

    private function procurement(array $overrides = []): PncpProcurement
    {
        return PncpProcurement::fromArray(PncpFixtures::procurement($overrides));
    }

    private function accepts(array $search, array $procurement = []): bool
    {
        return app(RadarMatcher::class)->matches($this->search($search), $this->procurement($procurement));
    }

    public function test_keywords_ignore_accents_and_case(): void
    {
        $this->assertTrue($this->accepts(['keywords' => ['ARBITRAGEM ESPORTIVA']]));
        $this->assertTrue($this->accepts(['keywords' => ['árbitros', 'arbitragem']]));
        $this->assertFalse($this->accepts(['keywords' => ['merenda escolar']]));
    }

    public function test_excluded_keywords_discard_the_edital(): void
    {
        $this->assertFalse($this->accepts(['keywords' => ['arbitragem'], 'excluded_keywords' => ['jogos municipais']]));
    }

    public function test_value_range_and_secret_budget(): void
    {
        $this->assertTrue($this->accepts(['min_value' => 100000, 'max_value' => 200000]));
        $this->assertFalse($this->accepts(['max_value' => 100000]));
        $this->assertTrue(
            $this->accepts(['max_value' => 100000], ['valorTotalEstimado' => null]),
            'orçamento sigiloso passa para o usuário decidir'
        );
    }

    public function test_location_by_uf_or_municipality(): void
    {
        $this->assertTrue($this->accepts(['ufs' => ['es']]));
        $this->assertFalse($this->accepts(['ufs' => ['MG']]));
        $this->assertTrue($this->accepts(['municipality_codes' => ['3204906']]));
        $this->assertFalse($this->accepts(['municipality_codes' => ['3201506']]));
    }

    public function test_builds_the_pncp_link_and_brasilia_dates(): void
    {
        $procurement = $this->procurement();

        $this->assertSame('https://pncp.gov.br/app/editais/27167477000112/2026/53', $procurement->pncpUrl);
        $this->assertSame('2026-12-18 12:00', $procurement->proposalsCloseAt->format('Y-m-d H:i'));
    }

    public function test_rejects_schedules_more_frequent_than_the_minimum(): void
    {
        $this->assertSame(30, RadarSearch::shortestIntervalMinutes('*/30 * * * *'));
        $this->assertSame(360, RadarSearch::shortestIntervalMinutes('0 8,14 * * *'));
    }
}
