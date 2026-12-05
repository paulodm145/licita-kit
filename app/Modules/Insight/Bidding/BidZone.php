<?php

namespace App\Modules\Insight\Bidding;

enum BidZone: string
{
    case Green = 'verde';
    case Yellow = 'amarela';
    case Red = 'vermelha';
    case AboveEstimate = 'acima_do_estimado';

    public function advice(): string
    {
        return match ($this) {
            self::Green => 'Lance acima do limite de inexequibilidade e acima do seu custo.',
            self::Yellow => 'Abaixo do limite de inexequibilidade: espere diligência e tenha o kit de exequibilidade pronto (planilha de custos e comprovantes).',
            self::Red => 'Abaixo do seu custo com a margem mínima: risco de prejuízo e de não conseguir executar o contrato.',
            self::AboveEstimate => 'Acima do valor estimado: a proposta pode ser desclassificada por preço (Lei 14.133/2021, art. 59, III).',
        };
    }
}
