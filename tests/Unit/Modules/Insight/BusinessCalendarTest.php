<?php

namespace Tests\Unit\Modules\Insight;

use App\Modules\Insight\Deadlines\BiddingDeadlines;
use App\Modules\Insight\Deadlines\BusinessCalendar;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class BusinessCalendarTest extends TestCase
{
    public function test_easter_and_good_friday(): void
    {
        $calendar = new BusinessCalendar;

        $this->assertSame('2026-04-05', $calendar->easter(2026)->format('Y-m-d'));
        $this->assertSame('2027-03-28', $calendar->easter(2027)->format('Y-m-d'));
        $this->assertFalse($calendar->isBusinessDay(CarbonImmutable::parse('2026-04-03')));
    }

    public function test_appeal_deadline_skips_weekends_and_holidays(): void
    {
        $deadlines = new BiddingDeadlines(new BusinessCalendar);

        // Sexta, 18/12/2026: conta seg 21, ter 22, qua 23.
        $friday = $deadlines->forAppeal(CarbonImmutable::parse('2026-12-18'));
        $this->assertSame('2026-12-23', $friday['appeal_reasons']['date']);

        // Quarta, 23/12/2026: qui 24, (25 é Natal), seg 28, ter 29.
        $christmas = $deadlines->forAppeal(CarbonImmutable::parse('2026-12-23'), CarbonImmutable::parse('2026-12-23'));
        $this->assertSame('2026-12-29', $christmas['appeal_reasons']['date']);
        $this->assertSame('2026-12-29', $christmas['counter_reasons']['date']);
    }

    public function test_impugnation_counts_backwards_and_respects_local_holidays(): void
    {
        // Abertura segunda, 07/12/2026: qui 03, sex 04 e... volta: sex 04, qui 03, qua 02.
        $national = (new BiddingDeadlines(new BusinessCalendar))->forOpening(CarbonImmutable::parse('2026-12-07'));
        $this->assertSame('2026-12-02', $national['impugnation_or_clarification']['date']);

        $local = (new BiddingDeadlines(new BusinessCalendar(['2026-12-03'])))->forOpening(CarbonImmutable::parse('2026-12-07'));
        $this->assertSame('2026-12-01', $local['impugnation_or_clarification']['date']);
    }
}
