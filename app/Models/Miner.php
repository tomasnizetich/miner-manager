<?php

namespace App\Models;

use Database\Factories\MinerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Miner extends Model
{
    /** @use HasFactory<MinerFactory> */
    use HasFactory;

    /**
     * user_id is not fillable: ownership is always taken from the
     * authenticated user, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'ip_address',
        'pool_url',
        'worker_name',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PoolChangeLog, $this>
     */
    public function poolChangeLogs(): HasMany
    {
        return $this->hasMany(PoolChangeLog::class);
    }
}
