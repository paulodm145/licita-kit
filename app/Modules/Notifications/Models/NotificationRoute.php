<?php

namespace App\Modules\Notifications\Models;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Para onde um usuário quer receber alertas: e-mail, Telegram ou ntfy.
 */
class NotificationRoute extends Model
{
    use BelongsToTenant;

    protected $fillable = ['user_id', 'channel', 'target', 'link_code', 'verified_at', 'enabled'];

    protected $hidden = ['link_code'];

    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'verified_at' => 'datetime',
            'enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDeliverable(): bool
    {
        return $this->enabled && $this->verified_at !== null && filled($this->target);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeDeliverable(Builder $query): void
    {
        $query->where('enabled', true)->whereNotNull('verified_at')->whereNotNull('target');
    }
}
