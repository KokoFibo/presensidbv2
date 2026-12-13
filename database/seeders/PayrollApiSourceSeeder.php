<?php

namespace Database\Seeders;

use App\Models\PayrollApiSource;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class PayrollApiSourceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'factoryv2' => [
                'display_name' => 'Factory',
                'base_url' => (string) config('services.payroll_api_sources.factoryv2_base_url'),
            ],
            'officev2' => [
                'display_name' => 'Office',
                'base_url' => (string) config('services.payroll_api_sources.officev2_base_url'),
            ],
            'stiv2' => [
                'display_name' => 'STI',
                'base_url' => (string) config('services.payroll_api_sources.stiv2_base_url'),
            ],
            'baiv2' => [
                'display_name' => 'BAI',
                'base_url' => (string) config('services.payroll_api_sources.baiv2_base_url'),
            ],
        ] as $code => $source) {
            PayrollApiSource::query()->updateOrCreate(
                ['payroll_company_code' => $code],
                [
                    'id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'presensi-api:'.$code)->toString(),
                    'display_name' => $source['display_name'],
                    'base_url' => rtrim($source['base_url'], '/'),
                    'is_active' => true,
                ],
            );
        }
    }
}
