<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceImportTask extends Model
{
    protected $fillable = [
        'user_id',
        'filename',
        'status',
        'total_rows',
        'processed_rows',
        'success_count',
        'failed_count',
        'skipped_count',
    ];

    /**
     * @return HasMany<DeviceImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(DeviceImportRow::class, 'task_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
