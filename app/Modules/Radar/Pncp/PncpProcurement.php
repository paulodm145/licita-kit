<?php

namespace App\Modules\Radar\Pncp;

use Carbon\CarbonImmutable;

/**
 * Uma contratação (edital) devolvida pela API de consultas do PNCP.
 */
final readonly class PncpProcurement
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $controlNumber,
        public string $title,
        public ?string $details,
        public ?string $organization,
        public ?string $organizationCnpj,
        public ?string $uf,
        public ?string $city,
        public ?string $ibgeCode,
        public ?string $modality,
        public ?float $estimatedValue,
        public ?CarbonImmutable $proposalsOpenAt,
        public ?CarbonImmutable $proposalsCloseAt,
        public ?string $sourceUrl,
        public ?string $pncpUrl,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $cnpj = data_get($data, 'orgaoEntidade.cnpj');
        $year = data_get($data, 'anoCompra');
        $sequence = data_get($data, 'sequencialCompra');

        return new self(
            controlNumber: (string) $data['numeroControlePNCP'],
            title: trim((string) ($data['objetoCompra'] ?? '')),
            details: self::nullableString($data['informacaoComplementar'] ?? null),
            organization: self::nullableString(data_get($data, 'orgaoEntidade.razaoSocial') ?? data_get($data, 'orgaoEntidade.razaosocial')),
            organizationCnpj: self::nullableString($cnpj),
            uf: self::nullableString(data_get($data, 'unidadeOrgao.ufSigla')),
            city: self::nullableString(data_get($data, 'unidadeOrgao.municipioNome')),
            ibgeCode: self::nullableString(data_get($data, 'unidadeOrgao.codigoIbge')),
            modality: self::nullableString($data['modalidadeNome'] ?? null),
            estimatedValue: isset($data['valorTotalEstimado']) ? (float) $data['valorTotalEstimado'] : null,
            proposalsOpenAt: self::date($data['dataAberturaProposta'] ?? null),
            proposalsCloseAt: self::date($data['dataEncerramentoProposta'] ?? null),
            sourceUrl: self::nullableString($data['linkSistemaOrigem'] ?? null),
            pncpUrl: $cnpj && $year && $sequence ? "https://pncp.gov.br/app/editais/{$cnpj}/{$year}/{$sequence}" : null,
            raw: $data,
        );
    }

    /**
     * Texto usado nos filtros de palavra-chave.
     */
    public function searchableText(): string
    {
        return trim($this->title.' '.($this->details ?? ''));
    }

    private static function nullableString(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        // A API devolve data e hora sem fuso, no horário de Brasília.
        return CarbonImmutable::parse($value, 'America/Sao_Paulo')->utc();
    }
}
