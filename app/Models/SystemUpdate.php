<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One run of the updater: from the installed version to a release.
 *
 * @property int $id
 * @property string|null $from_version
 * @property string|null $from_commit
 * @property string $to_version
 * @property list<string>|null $kept_files Local changes kept through the update; null keeps them all.
 * @property string $status pending|running|succeeded|failed
 * @property string|null $step
 * @property string|null $log
 * @property int|null $started_by
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 */
class SystemUpdate extends Model
{
    public const PENDING = 'pending';

    public const RUNNING = 'running';

    public const SUCCEEDED = 'succeeded';

    public const FAILED = 'failed';

    protected $fillable = ['from_version', 'from_commit', 'to_version', 'kept_files', 'status', 'step', 'log', 'started_by', 'started_at', 'finished_at'];

    protected $casts = [
        'kept_files' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::PENDING, self::RUNNING], true);
    }

    public function appendLog(string $line): void
    {
        $this->log = ltrim(($this->log ?? '')."\n".rtrim($line));
        $this->save();
    }
}
