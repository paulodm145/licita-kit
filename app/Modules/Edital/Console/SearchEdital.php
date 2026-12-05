<?php

namespace App\Modules\Edital\Console;

use App\Modules\Edital\Models\Document;
use App\Modules\Edital\Models\DocumentChunk;
use App\Modules\Tenancy\Console\Concerns\RunsInUserTenant;
use Illuminate\Console\Command;

class SearchEdital extends Command
{
    use RunsInUserTenant;

    protected $signature = 'edital:search {query} {document?} {--limit=5} {--user= : E-mail do dono do edital}';

    protected $description = 'Search the ingested chunks by similarity';

    public function handle(): int
    {
        return $this->runInUserTenant(fn () => $this->handleInTenant());
    }

    private function handleInTenant(): int
    {
        $query = $this->argument('query');
        $document = $this->argument('document')
            ? Document::query()->where('status', 'ready')->findOrFail($this->argument('document'))
            : Document::query()->where('status', 'ready')->latest()->firstOrFail();

        // O whereVectorSimilarTo aceita a string direta: o Laravel gera o
        // embedding da busca por conta própria e ordena por similaridade.
        $chunks = DocumentChunk::query()
            ->where('document_id', $document->id)
            ->whereVectorSimilarTo('embedding', $query, minSimilarity: 0.2)
            ->limit((int) $this->option('limit'))
            ->get();

        if ($chunks->isEmpty()) {
            $this->warn('Nenhum trecho encontrado. Tente baixar o minSimilarity.');

            return self::SUCCESS;
        }

        foreach ($chunks as $chunk) {
            $this->newLine();
            $this->line("<fg=yellow>--- página {$chunk->page} · pedaço #{$chunk->id} ---</>");
            $this->line($chunk->content);
        }

        $this->newLine();

        return self::SUCCESS;
    }
}
