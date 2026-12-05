<?php

namespace App\Modules\Edital\Support;

/**
 * Encontra a numeração de itens do edital ("9.4.1", "5.", "CLÁUSULA DÉCIMA")
 * para citar a origem como "item 9.4.1, página 12".
 *
 * Heurística simples por linha: número no começo da linha, com no máximo dois
 * dígitos no primeiro nível (evita anos e valores) e seguido de texto.
 */
class ClauseDetector
{
    private const NUMBERED = '/^\s*(\d{1,2}(?:\.\d{1,3}){0,5})(?:\.|\)|\s*[-–])?\s+(?=[[:alpha:]"“(])/mu';

    private const WRITTEN = '/^\s*(CL[ÁA]USULA\s+[[:alpha:]ºª\d]+(?:\s+[[:alpha:]]+)?)\b/mu';

    /**
     * Última marcação de item no texto (a que vale para o que vem depois).
     */
    public function lastIn(string $text): ?string
    {
        $markers = $this->all($text);

        return $markers === [] ? null : end($markers);
    }

    /**
     * Primeira marcação de item no texto.
     */
    public function firstIn(string $text): ?string
    {
        return $this->all($text)[0] ?? null;
    }

    /**
     * @return string[] marcações na ordem em que aparecem
     */
    public function all(string $text): array
    {
        $found = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            if (preg_match(self::NUMBERED, $line, $match)) {
                $found[] = rtrim($match[1], '.');
            } elseif (preg_match(self::WRITTEN, $line, $match)) {
                $found[] = mb_strtoupper(preg_replace('/\s+/u', ' ', trim($match[1])));
            }
        }

        return $found;
    }
}
