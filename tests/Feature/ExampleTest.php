<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_health_check_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_migrations_run_on_postgres_with_pgvector(): void
    {
        $this->assertDatabaseCount('document_chunks', 0);
    }
}
