<?php

namespace App\Modules\Ai\Exceptions;

use RuntimeException;

class MissingAiCredentialException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Cadastre a chave de IA da sua organização antes de analisar editais.');
    }
}
