<?php

namespace Tests\Feature\Radar;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Models\NotificationRoute;
use App\Modules\Radar\Actions\RunRadarSearch;
use App\Modules\Radar\Jobs\RunRadarSearchJob;
use App\Modules\Radar\Models\RadarMatch;
use App\Modules\Radar\Models\RadarSearch;
use App\Modules\Radar\Notifications\NewEditaisFound;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\PncpFixtures;
use Tests\TestCase;

class RadarTest extends TestCase
{
    use RefreshDatabase;

    private function searchFor(User $user, array $attributes = []): RadarSearch
    {
        return app(CurrentTenant::class)->run($user->tenant, fn () => RadarSearch::create(array_merge([
            'user_id' => $user->id,
            'name' => 'Arbitragem ES',
            'keywords' => ['arbitragem'],
            'ufs' => ['ES'],
            'modalities' => [6],
            'schedule' => '0 8 * * *',
        ], $attributes)));
    }

    private function fakePncp(array $items): void
    {
        Http::fake(['pncp.gov.br/api/consulta/*' => Http::response(PncpFixtures::page($items))]);
    }

    public function test_run_stores_new_matches_once_and_notifies(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $search = $this->searchFor($user);
        $this->fakePncp([
            PncpFixtures::procurement(),
            PncpFixtures::procurement(['numeroControlePNCP' => 'outro', 'objetoCompra' => 'Aquisição de merenda escolar']),
        ]);

        $run = fn () => app(CurrentTenant::class)->run($user->tenant, fn () => app(RunRadarSearch::class)->handle($search->fresh()));

        $this->assertCount(1, $run());
        $this->assertCount(0, $run(), 'o mesmo edital não é avisado duas vezes');

        Notification::assertSentToTimes($user, NewEditaisFound::class, 1);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/v1/contratacoes/proposta')
            && $request['uf'] === 'ES'
            && $request['codigoModalidadeContratacao'] === 6);

        $match = app(CurrentTenant::class)->run($user->tenant, fn () => RadarMatch::first());
        $this->assertNotNull($match->notified_at);
        $this->assertSame('São Mateus', $match->city);
    }

    public function test_pncp_failure_is_recorded_on_the_search(): void
    {
        Http::fake(['pncp.gov.br/*' => Http::response('erro', 500)]);
        $user = User::factory()->create();
        $search = $this->searchFor($user);

        try {
            app(CurrentTenant::class)->run($user->tenant, fn () => app(RunRadarSearch::class)->handle($search));
            $this->fail('deveria lançar exceção');
        } catch (\RuntimeException) {
        }

        $this->assertStringContainsString('500', $search->fresh()->last_error);
    }

    public function test_204_means_no_results(): void
    {
        Http::fake(['pncp.gov.br/*' => Http::response(null, 204)]);
        $user = User::factory()->create();
        $search = $this->searchFor($user);

        $new = app(CurrentTenant::class)->run($user->tenant, fn () => app(RunRadarSearch::class)->handle($search));

        $this->assertCount(0, $new);
        $this->assertNull($search->fresh()->last_error);
    }

    public function test_alert_reaches_the_users_push_channel(): void
    {
        $this->fakePncp([PncpFixtures::procurement()]);
        Http::fake(['ntfy.sh/*' => Http::response(['id' => '1'])]);
        $user = User::factory()->create();
        app(CurrentTenant::class)->run($user->tenant, fn () => NotificationRoute::create([
            'user_id' => $user->id, 'channel' => NotificationChannel::Ntfy, 'target' => 'lk-topico', 'verified_at' => now(),
        ]));
        $search = $this->searchFor($user);

        app(CurrentTenant::class)->run($user->tenant, fn () => app(RunRadarSearch::class)->handle($search));

        Http::assertSent(fn (Request $request) => $request->url() === 'https://ntfy.sh/lk-topico'
            && str_contains($request->body(), 'arbitragem esportiva')
            && str_contains($request->body(), 'R$'));
    }

    public function test_dispatcher_queues_due_searches_of_every_tenant_in_their_own_tenant(): void
    {
        Queue::fake();
        $a = $this->searchFor(User::factory()->create());
        $b = $this->searchFor(User::factory()->create());
        $later = $this->searchFor(User::factory()->create());

        RadarSearch::withoutGlobalScopes()->whereKey([$a->id, $b->id])->update(['next_run_at' => now()->subMinute()]);

        $this->artisan('radar:dispatch-due')->assertSuccessful();

        Queue::assertPushed(RunRadarSearchJob::class, 2);
        Queue::assertNotPushed(RunRadarSearchJob::class, fn ($job) => $job->searchId === $later->id);
        $this->assertTrue(RadarSearch::withoutGlobalScopes()->find($a->id)->next_run_at->isFuture());
    }

    public function test_api_creates_searches_with_defaults_and_validates_schedule(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/radar/searches', [
            'name' => 'Arbitragem', 'keywords' => ['arbitragem'], 'ufs' => ['es'], 'schedule' => '*/10 * * * *',
        ])->assertUnprocessable()->assertJsonValidationErrors('schedule');

        $this->actingAs($user)->postJson('/radar/searches', [
            'name' => 'Arbitragem', 'keywords' => ['arbitragem'], 'ufs' => ['es'], 'schedule' => '0 8,14 * * 1-5',
        ])->assertCreated()
            ->assertJsonPath('ufs', ['ES'])
            ->assertJsonPath('modalities', [6, 4, 8]);
    }

    public function test_tenants_cannot_see_or_run_each_others_searches(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $search = $this->searchFor($owner);

        $this->actingAs($intruder)->getJson("/radar/searches/{$search->id}")->assertNotFound();
        $this->actingAs($intruder)->postJson("/radar/searches/{$search->id}/run")->assertNotFound();
        $this->actingAs($intruder)->getJson('/radar/searches')->assertJsonPath('total', 0);

        $this->actingAs($owner)->getJson("/radar/searches/{$search->id}")->assertOk();
        $this->actingAs($owner)->postJson("/radar/searches/{$search->id}/run")->assertAccepted();
        Queue::assertPushed(RunRadarSearchJob::class);
    }

    public function test_matches_api_paginates_with_skip_and_take(): void
    {
        $user = User::factory()->create();
        $search = $this->searchFor($user);
        app(CurrentTenant::class)->run($user->tenant, function () use ($search) {
            foreach (range(1, 3) as $i) {
                RadarMatch::create([
                    'radar_search_id' => $search->id, 'control_number' => "c{$i}", 'title' => "Edital {$i}",
                    'payload' => [], 'proposals_close_at' => now()->addDays($i),
                ]);
            }
        });

        $this->actingAs($user)->getJson('/radar/matches?skip=1&take=1')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('data.0.title', 'Edital 2');
    }
}
