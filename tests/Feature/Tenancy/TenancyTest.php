<?php

namespace Tests\Feature\Tenancy;

use App\Models\User;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use App\Modules\Tenancy\CurrentTenant;
use App\Modules\Tenancy\Exceptions\MissingTenantException;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Scopes\TenantScope;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private CurrentTenant $current;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('tenancy_probes', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('tenant_id')->constrained();
            $table->string('label');
        });

        $this->current = app(CurrentTenant::class);
        TenancyProbeJob::$seen = [];
    }

    public function test_queries_only_see_the_current_tenant(): void
    {
        [$a, $b] = Tenant::factory()->count(2)->create();

        $this->current->run($a, fn () => TenancyProbe::create(['label' => 'a']));
        $this->current->run($b, fn () => TenancyProbe::create(['label' => 'b']));

        $this->assertSame(['a'], $this->current->run($a, fn () => TenancyProbe::pluck('label')->all()));
        $this->assertSame(['b'], $this->current->run($b, fn () => TenancyProbe::pluck('label')->all()));
    }

    public function test_queries_without_tenant_return_nothing(): void
    {
        $tenant = Tenant::factory()->create();
        $this->current->run($tenant, fn () => TenancyProbe::create(['label' => 'a']));

        $this->assertSame(0, TenancyProbe::count());
        $this->assertSame(1, TenancyProbe::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_creating_without_tenant_fails(): void
    {
        $this->expectException(MissingTenantException::class);

        TenancyProbe::create(['label' => 'orphan']);
    }

    public function test_a_tenant_cannot_find_another_tenants_record_by_id(): void
    {
        [$a, $b] = Tenant::factory()->count(2)->create();
        $probe = $this->current->run($a, fn () => TenancyProbe::create(['label' => 'a']));

        $this->assertNull($this->current->run($b, fn () => TenancyProbe::find($probe->id)));
    }

    public function test_queued_jobs_run_in_the_tenant_that_dispatched_them(): void
    {
        config(['queue.default' => 'database']);
        [$a, $b] = Tenant::factory()->count(2)->create();

        // PendingDispatch só enfileira no destrutor: o despacho precisa
        // terminar dentro do run(), por isso o corpo é um bloco, não arrow fn.
        $this->current->run($a, function () {
            TenancyProbeJob::dispatch();
        });
        $this->current->run($b, function () {
            TenancyProbeJob::dispatch();
        });

        $this->assertNull($this->current->id());

        $this->artisan('queue:work', ['--once' => true, '--queue' => 'default']);
        $this->artisan('queue:work', ['--once' => true, '--queue' => 'default']);

        $this->assertSame([$a->id, $b->id], TenancyProbeJob::$seen);
        $this->assertNull($this->current->id(), 'o tenant do job não pode vazar para fora dele');
    }

    public function test_sync_jobs_restore_the_previous_tenant(): void
    {
        [$a] = Tenant::factory()->count(1)->create();

        $this->current->run($a, function () use ($a) {
            TenancyProbeJob::dispatchSync();

            $this->assertSame($a->id, $this->current->id());
        });

        $this->assertSame([$a->id], TenancyProbeJob::$seen);
    }

    public function test_middleware_sets_the_tenant_from_the_logged_user(): void
    {
        Route::middleware(['web', 'auth', 'tenant'])
            ->get('/_probe', fn () => ['tenant' => app(CurrentTenant::class)->id()]);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/_probe')->assertOk()->assertJson(['tenant' => $user->tenant_id]);
        $this->assertNull($this->current->id());
    }

    public function test_middleware_blocks_suspended_tenants(): void
    {
        Route::middleware(['web', 'auth', 'tenant'])->get('/_probe', fn () => 'ok');

        $user = User::factory()->for(Tenant::factory()->suspended())->create();

        $this->actingAs($user)->get('/_probe')->assertForbidden();
    }

    public function test_command_creates_tenant_and_first_user(): void
    {
        $this->artisan('tenant:create', ['name' => 'PRB Eventos', 'email' => 'Paulo@Example.com'])
            ->assertSuccessful();

        $user = User::where('email', 'paulo@example.com')->firstOrFail();
        $this->assertSame('PRB Eventos', $user->tenant->name);

        $this->artisan('tenant:create', ['name' => 'Outra', 'email' => 'paulo@example.com'])
            ->expectsOutputToContain('já existe')
            ->assertFailed();
    }
}

class TenancyProbe extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['label'];
}

class TenancyProbeJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    /** @var array<int, string|null> */
    public static array $seen = [];

    public function handle(CurrentTenant $current): void
    {
        self::$seen[] = $current->id();
    }
}
