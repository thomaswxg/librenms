<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceImportRow extends Model
{
    protected $fillable = [
        'task_id',
        'row_number',
        'hostname',
        'display',
        'snmp_version',
        'poller_group',
        'force_add',
        'status',
        'device_id',
        'message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'force_add' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<DeviceImportTask, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(DeviceImportTask::class, 'task_id');
    }
}
