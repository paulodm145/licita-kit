<?php

namespace App\Modules\Insight\Bidding;

/**
 * Natureza do objeto, que define o critério padrão de inexequibilidade.
 */
enum ObjectType: string
{
    case GoodsAndServices = 'bens_servicos';
    case Engineering = 'engenharia';

    /**
     * Percentual do valor orçado abaixo do qual a proposta é suspeita.
     */
    public function defaultThreshold(): float
    {
        return match ($this) {
            self::GoodsAndServices => 0.50,
            self::Engineering => 0.75,
        };
    }

    public function legalBasis(): string
    {
        return match ($this) {
            self::GoodsAndServices => 'IN SEGES/ME 73/2022, art. 34: abaixo de 50% do valor orçado é indício de inexequibilidade, e a Administração deve fazer diligência antes de desclassificar.',
            self::Engineering => 'Lei 14.133/2021, art. 59, § 4º: abaixo de 75% do valor orçado. O TCU entende que a presunção é relativa e o licitante pode demonstrar a exequibilidade.',
        };
    }
}
