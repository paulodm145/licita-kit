<?php

namespace Tests\Feature\Edital;

use App\Models\User;
use App\Modules\Edital\Models\Document;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EditalTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_documents_are_isolated_per_tenant(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $current = app(CurrentTenant::class);

        $doc = $current->run($a->tenant, fn () => Document::create([
            'original_name' => 'edital.pdf', 'storage_path' => 'x', 'status' => 'ready',
        ]));

        $this->assertSame($a->tenant_id, $doc->tenant_id);
        $this->assertNull($current->run($b->tenant, fn () => Document::find($doc->id)));
        $this->assertNotNull($current->run($a->tenant, fn () => Document::find($doc->id)));
    }

    public function test_analyze_requires_login(): void
    {
        $this->postJson('/editais/analyze', ['edital' => UploadedFile::fake()->create('e.pdf', 10, 'application/pdf')])
            ->assertUnauthorized();
    }
}
