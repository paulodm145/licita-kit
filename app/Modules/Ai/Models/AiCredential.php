<?php

namespace App\Modules\Ai\Models;

use App\Modules\Ai\Enums\AiDriver;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Chave de IA do tenant (BYOK). O custo das chamadas é do próprio cliente.
 */
class AiCredential extends Model
{
    use BelongsToTenant;

    protected $fillable = ['provider', 'api_key', 'chat_model', 'embedding_model', 'embedding_dimensions', 'active'];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'provider' => AiDriver::class,
            'api_key' => 'encrypted',
            'embedding_dimensions' => 'integer',
            'active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $credential): void {
            if ($credential->isDirty('api_key')) {
                // Só os últimos caracteres ficam legíveis, para o usuário reconhecer a chave.
                $credential->key_hint = mb_substr((string) $credential->api_key, -4);
            }
        });
    }
}
