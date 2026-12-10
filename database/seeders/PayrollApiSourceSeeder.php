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
            'factory' => [
                'display_name' => 'Factory',
                'base_url' => (string) config(
                    'services.payroll_api_sources.factory_base_url',
                    'http://127.0.0.1:8000',
                ),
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
