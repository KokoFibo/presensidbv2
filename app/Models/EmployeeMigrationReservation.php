<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeMigrationReservation extends Model
{
    protected $fillable = [
        'operation_id',
        'user_id',
        'source_db_code',
        'target_db_code',
        'source_nip',
        'target_nip',
        'target_reservation_key',
        'snapshot_hash',
        'committed_hash',
        'previous_payload',
        'target_payload',
        'status',
        'committed_at',
        'cancelled_at',
        'rolled_back_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_payload' => 'array',
            'target_payload' => 'array',
            'committed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }
}
