<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only audit trail of pool URL changes.
 */
class PoolChangeLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'miner_id',
        'old_pool_url',
        'new_pool_url',
        'ip_address',
        'user_agent',
    ];

    protected static function booted(): void
    {
        // Audit entries must never be edited or removed through the app.
        static::updating(fn () => throw new LogicException('Audit log entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Audit log entries are immutable.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Miner, $this>
     */
    public function miner(): BelongsTo
    {
        return $this->belongsTo(Miner::class);
    }
}
