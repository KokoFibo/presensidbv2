<?php

namespace App\Support;

use Illuminate\Support\Str;

final class TenantCode
{
    /**
     * @var array<string, string>
     */
    private const ALIASES = [
        'payroll' => 'factoryv2',
        'factory' => 'factoryv2',
        'salary' => 'officev2',
        'office' => 'officev2',
        'sti' => 'stiv2',
        'bai' => 'baiv2',
    ];

    public static function canonical(string $value): string
    {
        $normalized = Str::lower(trim($value));

        return self::ALIASES[$normalized] ?? $normalized;
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return ['factoryv2', 'officev2', 'stiv2', 'baiv2'];
    }
}
