<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class PayrollApiSource extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'payroll_company_code',
        'display_name',
        'base_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PayrollApiSource $source): void {
            if (blank($source->id)) {
                $source->id = Uuid::uuid5(
                    Uuid::NAMESPACE_URL,
                    'presensi-api:'.$source->payroll_company_code,
                )->toString();
            }
        });
    }
}
