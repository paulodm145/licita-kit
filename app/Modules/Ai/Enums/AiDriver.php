<?php

namespace App\Modules\Ai\Enums;

/**
 * Provedores aceitos no cadastro de credenciais. Comece pequeno: cada novo
 * provedor precisa de um modelo de embedding com a dimensão da coluna vector.
 */
enum AiDriver: string
{
    case OpenAi = 'openai';
}
