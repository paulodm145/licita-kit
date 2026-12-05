<?php

namespace App\Modules\Radar\Enums;

/**
 * Modalidades de contratação do PNCP (tabela de domínio 5.2 do manual da API
 * de consultas). A API exige a modalidade em cada consulta.
 */
enum PncpModality: int
{
    case LeilaoEletronico = 1;
    case DialogoCompetitivo = 2;
    case Concurso = 3;
    case ConcorrenciaEletronica = 4;
    case ConcorrenciaPresencial = 5;
    case PregaoEletronico = 6;
    case PregaoPresencial = 7;
    case Dispensa = 8;
    case Inexigibilidade = 9;
    case ManifestacaoInteresse = 10;
    case PreQualificacao = 11;
    case Credenciamento = 12;
    case LeilaoPresencial = 13;

    public function label(): string
    {
        return match ($this) {
            self::LeilaoEletronico => 'Leilão - Eletrônico',
            self::DialogoCompetitivo => 'Diálogo Competitivo',
            self::Concurso => 'Concurso',
            self::ConcorrenciaEletronica => 'Concorrência - Eletrônica',
            self::ConcorrenciaPresencial => 'Concorrência - Presencial',
            self::PregaoEletronico => 'Pregão - Eletrônico',
            self::PregaoPresencial => 'Pregão - Presencial',
            self::Dispensa => 'Dispensa de Licitação',
            self::Inexigibilidade => 'Inexigibilidade',
            self::ManifestacaoInteresse => 'Manifestação de Interesse',
            self::PreQualificacao => 'Pré-qualificação',
            self::Credenciamento => 'Credenciamento',
            self::LeilaoPresencial => 'Leilão - Presencial',
        };
    }

    /**
     * Padrão das buscas novas: o que uma empresa de serviços costuma disputar.
     *
     * @return int[]
     */
    public static function defaults(): array
    {
        return [self::PregaoEletronico->value, self::ConcorrenciaEletronica->value, self::Dispensa->value];
    }
}
