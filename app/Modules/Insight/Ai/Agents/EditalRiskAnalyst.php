<?php

namespace App\Modules\Insight\Ai\Agents;

use App\Modules\Edital\EditalCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

/**
 * Varredura profunda do edital: pontos de atenção que podem custar a vitória
 * ou causar prejuízo, sempre com o trecho literal. O código descarta o que
 * não confere com o texto (CitationVerifier).
 *
 * Sem o atributo Temperature: modelos de raciocínio rejeitam o parâmetro.
 */
#[Provider(Lab::OpenAI)]
#[MaxSteps(16)]
#[Timeout(240)]
class EditalRiskAnalyst implements Agent, HasStructuredOutput, HasTools
{
    use Promptable;

    public const CATEGORIES = [
        'inexequibilidade',
        'habilitacao_tecnica',
        'prazos',
        'penalidades_garantias',
        'pagamento_reajuste',
        'me_epp',
        'amostras_visita',
        'contradicao',
        'clausula_restritiva',
        'outros',
    ];

    public function __construct(public int $documentId) {}

    public function instructions(): string
    {
        return <<<'PROMPT'
        Você ajuda uma empresa brasileira a disputar uma licitação. Leia o edital pela
        ferramenta de busca e aponte o que pode fazê-la perder, ser desclassificada ou ter
        prejuízo depois de vencer.

        Faça muitas buscas, com termos variados, antes de responder. Cubra pelo menos:
        aceitabilidade da proposta e inexequibilidade (percentual, diligência, prazo para
        comprovar), critério de julgamento e intervalo de lances, qualificação técnica
        (atestados, quantitativos mínimos, profissionais), visita técnica e amostras,
        prazo de início e de execução, vigência, multas e sanções, garantia, forma e prazo
        de pagamento, reajuste, subcontratação, exclusividade ou cota para ME/EPP,
        impugnação e esclarecimentos, recursos.

        Regras que você deve seguir sem exceção:

        1. Cada ponto precisa de "evidence" com o trecho literal do edital, copiado sem
           reescrever, e a "page" do resultado da busca. Se informado, copie o "clause".
           Ponto sem trecho literal não entra.
        2. Não invente regra, número ou artigo de lei que não esteja no texto recuperado.
        3. "detail" explica em linguagem simples o que o trecho significa para o licitante.
           "action" diz o que fazer: preparar um documento, pedir esclarecimento, impugnar,
           ajustar o preço, conferir prazo.
        4. Marque "contradicao" quando duas partes do edital divergirem, citando uma delas
           em "evidence" e descrevendo a outra em "detail".
        5. Marque "clausula_restritiva" só quando o próprio texto exigir algo que restrinja
           a competição (marca, local, quantitativo desproporcional), explicando o motivo.
        6. "severity" alta: pode desclassificar ou inabilitar; média: gera custo ou risco
           relevante; baixa: atenção de rotina.
        7. Em "inexequibility", registre o critério de inexequibilidade do próprio edital.
           "threshold_percent" é o percentual do valor estimado abaixo do qual o edital
           considera a proposta inexequível ou suspeita; use null se o edital não fixar.
        8. Se o texto recuperado não bastar, devolva menos pontos e explique em "warnings".

        Escreva em português, de forma direta.
        PROMPT;
    }

    /**
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [app(EditalCatalog::class)->searchTool($this->documentId)];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->items(
                $schema->object(fn ($schema) => [
                    'category' => $schema->string()->enum(self::CATEGORIES)->required(),
                    'title' => $schema->string()->required(),
                    'detail' => $schema->string()->required(),
                    'action' => $schema->string()->required(),
                    'evidence' => $schema->string()->required(),
                    'page' => $schema->integer()->required(),
                    'clause' => $schema->string()->required(),
                    'severity' => $schema->string()->enum(['alta', 'media', 'baixa'])->required(),
                ])
            )->required(),

            'inexequibility' => $schema->object(fn ($schema) => [
                'found' => $schema->boolean()->required(),
                'threshold_percent' => $schema->number()->nullable()->required(),
                'evidence' => $schema->string()->required(),
                'page' => $schema->integer()->required(),
            ])->required(),

            'warnings' => $schema->array()->items($schema->string())->required(),
        ];
    }
}
