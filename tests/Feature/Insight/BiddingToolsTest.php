<?php

namespace Tests\Feature\Insight;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BiddingToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bid_range_endpoint(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/insight/bid-range', [
                'estimated_value' => 185000, 'object_type' => 'bens_servicos',
                'cost' => 70000, 'min_margin_percent' => 15, 'bid' => 85000,
            ])
            ->assertOk()
            ->assertJsonPath('legal_floor', 92500)
            ->assertJsonPath('cost_floor', 80500)
            ->assertJsonPath('bid.zone', 'amarela')
            ->assertJsonPath('needs_exequibility_kit', true);
    }

    public function test_deadlines_endpoint(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/insight/deadlines', ['decision_date' => '2026-12-18', 'opening_date' => '2026-12-07'])
            ->assertOk()
            ->assertJsonPath('deadlines.appeal_reasons.date', '2026-12-23')
            ->assertJsonPath('deadlines.impugnation_or_clarification.date', '2026-12-02');
    }

    public function test_requires_login(): void
    {
        $this->postJson('/insight/bid-range', [])->assertUnauthorized();
    }
}
