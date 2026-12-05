<?php

namespace App\Modules\Edital\Console;

use App\Modules\Ai\TenantAi;
use App\Modules\Edital\Ai\Agents\HabilitationAnalyst;
use App\Modules\Edital\Models\Document;
use App\Modules\Tenancy\Console\Concerns\RunsInUserTenant;
use Illuminate\Console\Command;

class AnalyzeEdital extends Command
{
    use RunsInUserTenant;

    protected $signature = 'edital:analyze {document?} {--user= : E-mail do dono do edital}';

    protected $description = 'Ask the agent for the habilitation checklist of an ingested document';

    public function handle(): int
    {
        return $this->runInUserTenant(fn () => $this->handleInTenant());
    }

    private function handleInTenant(): int
    {
        $document = $this->argument('document')
            ? Document::query()->where('status', 'ready')->findOrFail($this->argument('document'))
            : Document::query()->where('status', 'ready')->latest()->firstOrFail();

        $this->info("Analisando {$document->original_name}...");

        $response = HabilitationAnalyst::make(document: $document)
            ->prompt(
                'Monte a lista de documentos de habilitação exigidos por este edital.',
                provider: app(TenantAi::class)->provider(),
                model: app(TenantAi::class)->chatModel(),
            );

        $rows = collect($response['documents'] ?? [])->map(fn (array $item) => [
            $item['name'],
            $item['category'],
            $item['requirement'],
            $item['page'] ?? '',
            $item['confidence'],
        ])->all();

        $this->newLine();
        $this->table(['Documento', 'Categoria', 'Exigência', 'Pág.', 'Confiança'], $rows);

        $warnings = $response['warnings'] ?? [];

        if ($warnings !== []) {
            $this->newLine();
            $this->warn('Alertas:');

            foreach ($warnings as $warning) {
                $this->line(' - '.$warning);
            }
        }

        $this->newLine();
        $this->info(count($rows).' documentos identificados.');

        return self::SUCCESS;
    }
}
