<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeveloperEmployeeContext extends Model
{
    protected $fillable = [
        'token_id',
        'developer_user_id',
        'employee_user_id',
    ];

    public function developer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'developer_user_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }
}
