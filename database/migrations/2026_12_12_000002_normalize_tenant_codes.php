<?php

use App\Support\TenantCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'payroll' => 'factoryv2',
            'factory' => 'factoryv2',
            'salary' => 'officev2',
            'office' => 'officev2',
            'sti' => 'stiv2',
            'bai' => 'baiv2',
        ] as $oldCode => $newCode) {
            DB::table('users')
                ->where('db_code', $oldCode)
                ->update(['db_code' => $newCode]);
        }

        DB::table('users')
            ->where('role', '<', 8)
            ->update(['role' => 1]);
        DB::statement('UPDATE users SET outsource = 1 - outsource WHERE outsource IN (0, 1)');

        $sources = DB::table('payroll_api_sources')->get()
            ->groupBy(fn (object $source): string => TenantCode::canonical((string) $source->payroll_company_code));

        foreach ($sources as $newCode => $group) {
            $keep = $group->firstWhere('payroll_company_code', $newCode) ?? $group->first();

            DB::table('payroll_api_sources')
                ->whereIn('id', $group->pluck('id')->reject(fn ($id): bool => $id === $keep->id))
                ->delete();
            DB::table('payroll_api_sources')
                ->where('id', $keep->id)
                ->update([
                    'id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'presensi-api:'.$newCode)->toString(),
                    'payroll_company_code' => $newCode,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Tenant codes are canonical after this migration and are not reverted automatically.
    }
};
