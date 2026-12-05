<?php

namespace App\Modules\Tenancy\Exceptions;

use LogicException;

class MissingTenantException extends LogicException
{
    public static function forModel(string $model): self
    {
        return new self("Não há tenant ativo para gravar {$model}. Use CurrentTenant::run() fora de requisições.");
    }
}
