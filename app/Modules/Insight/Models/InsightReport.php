<?php

namespace App\Modules\Insight\Models;

use App\Modules\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class InsightReport extends Model
{
    use BelongsToTenant;

    public const STATUS_PENDING = 'pending';

    public const STATUS_RUNNING = 'running';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    protected $fillable = ['document_id', 'user_id', 'type', 'status', 'result', 'discarded_count', 'error'];

    protected function casts(): array
    {
        return ['result' => 'array'];
    }
}
