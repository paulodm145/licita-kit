<?php

namespace App\Modules\Insight\Citations;

use App\Modules\Edital\Support\ClauseDetector;
use Illuminate\Support\Str;

/**
 * Confere de forma determinística que um trecho citado pela IA existe no
 * edital, e descobre a página e o item reais. Citação que não confere é
 * descartada: nenhuma dica chega ao usuário sem prova no texto.
 */
class CitationVerifier
{
    /** Trechos curtos demais aparecem em qualquer edital e não provam nada. */
    private const MIN_QUOTE_LENGTH = 20;

    private const MIN_FRAGMENT_LENGTH = 12;

    public function __construct(private ClauseDetector $clauses) {}

    /**
     * @param  array<int, string>  $pages  Texto por página, indexado a partir de 1.
     * @return array{page: int, clause: ?string}|null
     */
    public function verify(array $pages, string $quote, ?int $claimedPage = null): ?array
    {
        $fragments = $this->fragments($quote);

        if ($fragments === []) {
            return null;
        }

        foreach ($this->candidatePages($pages, $claimedPage) as $page) {
            $normalizedPage = $this->normalize($pages[$page]);

            if ($this->containsInOrder($normalizedPage, $fragments)) {
                return ['page' => $page, 'clause' => $this->clauseAt($pages, $page, $fragments[0])];
            }
        }

        return null;
    }

    public function normalize(string $text): string
    {
        // Junta palavras hifenizadas na quebra de linha antes de normalizar.
        $text = preg_replace('/(\p{L})-\s*\R\s*(\p{L})/u', '$1$2', $text) ?? $text;

        return Str::of($text)->ascii()->lower()
            ->replaceMatches('/[“”"\'`´]/', '')
            ->squish()
            ->toString();
    }

    /**
     * A IA às vezes encurta a citação com reticências: cada parte precisa
     * existir, na ordem.
     *
     * @return string[]
     */
    private function fragments(string $quote): array
    {
        if (mb_strlen(trim($quote)) < self::MIN_QUOTE_LENGTH) {
            return [];
        }

        $parts = preg_split('/\s*(?:\.\.\.|…|\[\.\.\.\])\s*/u', $quote) ?: [];

        return array_values(array_filter(
            array_map(fn ($part) => $this->normalize($part), $parts),
            fn ($part) => mb_strlen($part) >= self::MIN_FRAGMENT_LENGTH,
        ));
    }

    /**
     * Página informada primeiro, depois as vizinhas (a IA erra a página por
     * um com frequência) e por fim o documento inteiro.
     *
     * @param  array<int, string>  $pages
     * @return int[]
     */
    private function candidatePages(array $pages, ?int $claimed): array
    {
        $order = $claimed !== null ? [$claimed, $claimed - 1, $claimed + 1] : [];

        return array_values(array_unique(array_filter(
            [...$order, ...array_keys($pages)],
            fn ($page) => isset($pages[$page]),
        )));
    }

    /**
     * @param  string[]  $fragments
     */
    private function containsInOrder(string $haystack, array $fragments): bool
    {
        $offset = 0;

        foreach ($fragments as $fragment) {
            $position = mb_strpos($haystack, $fragment, $offset);

            if ($position === false) {
                return false;
            }

            $offset = $position + mb_strlen($fragment);
        }

        return true;
    }

    /**
     * Item vigente no ponto da citação: última numeração antes dela na mesma
     * página ou, se não houver, nas páginas anteriores.
     *
     * @param  array<int, string>  $pages
     */
    private function clauseAt(array $pages, int $page, string $firstFragment): ?string
    {
        $lines = preg_split('/\R/u', $pages[$page]) ?: [];
        $probe = mb_substr($firstFragment, 0, 25);
        $before = [];
        $accumulated = '';

        foreach ($lines as $line) {
            $before[] = $line;
            $accumulated = trim($accumulated.' '.$this->normalize($line));

            if (str_contains($accumulated, $probe)) {
                break;
            }
        }

        $clause = $this->clauses->lastIn(implode("\n", $before));

        for ($previous = $page - 1; $clause === null && $previous >= 1; $previous--) {
            $clause = $this->clauses->lastIn($pages[$previous] ?? '');
        }

        return $clause;
    }
}
