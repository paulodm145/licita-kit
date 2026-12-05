<?php

namespace App\Modules\Ai\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

class MissingAiCredentialException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Cadastre a chave de IA da sua organização antes de analisar editais.');
    }

    /**
     * Resposta HTTP 422 com a mensagem, em vez de erro 500.
     */
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
