<?php

namespace App\Http\Controllers;

use App\Actions\AttendanceTokenIssuer;
use App\Actions\PresensiUserPresenter;
use App\Models\DeveloperEmployeeContext;
use App\Models\PayrollApiSource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DeveloperEmployeeContextController extends Controller
{
    public function companies(): JsonResponse
    {
        $activeCodes = PayrollApiSource::query()
            ->where('is_active', true)
            ->orderBy('display_name')
            ->get(['payroll_company_code', 'display_name']);

        $companyNames = User::query()
            ->whereIn('db_code', $activeCodes->pluck('payroll_company_code'))
            ->where('role', '<', 8)
            ->where('is_active', true)
            ->whereNotNull('nip')
            ->whereNotNull('company_name')
            ->orderBy('company_name')
            ->get(['db_code', 'company_name'])
            ->unique('db_code')
            ->pluck('company_name', 'db_code');

        return response()->json([
            'companies' => $activeCodes
                ->map(fn (PayrollApiSource $source): array => [
                    'db_code' => $source->payroll_company_code,
                    'name' => $companyNames[$source->payroll_company_code] ?? $source->display_name,
                ])
                ->values(),
        ]);
    }

    public function employees(Request $request): JsonResponse
    {
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);
        $dbCode = mb_strtolower(trim($data['db_code']));
        $this->assertActiveSource($dbCode);
        $query = trim((string) ($data['q'] ?? ''));

        $employees = User::query()
            ->where('db_code', $dbCode)
            ->where('role', '<', 8)
            ->where('is_active', true)
            ->whereNotNull('nip')
            ->when($query !== '', function ($builder) use ($query): void {
                $builder->where(function ($employeeQuery) use ($query): void {
                    $employeeQuery
                        ->where('name', 'like', "%{$query}%")
                        ->orWhere('nip', 'like', "%{$query}%");
                });
            })
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'company_name', 'db_code', 'nip', 'role'])
            ->map(fn (User $employee): array => [
                'id' => $employee->id,
                'name' => $employee->name,
                'company_name' => $employee->company_name,
                'db_code' => $employee->db_code,
                'nip' => $employee->nip,
            ]);

        return response()->json(['employees' => $employees]);
    }

    public function select(
        Request $request,
        AttendanceTokenIssuer $attendanceTokens,
        PresensiUserPresenter $presenter,
    ): JsonResponse {
        $developer = $request->user();
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
        ]);
        $dbCode = mb_strtolower(trim($data['db_code']));
        $employees = User::query()
            ->where('db_code', $dbCode)
            ->where('nip', $data['nip'])
            ->where('role', '<', 8)
            ->where('is_active', true)
            ->whereNotNull('nip')
            ->limit(2)
            ->get();

        if ($employees->isEmpty()) {
            throw ValidationException::withMessages([
                'nip' => 'NIP tidak ditemukan pada db_code tersebut atau karyawan tidak aktif.',
            ]);
        }

        if ($employees->count() > 1) {
            throw ValidationException::withMessages([
                'nip' => 'NIP ganda pada db_code tersebut. Perbaiki data karyawan terlebih dahulu.',
            ]);
        }

        $employee = $employees->first();
        $this->assertActiveSource($dbCode);
        $tokenId = $developer->currentAccessToken()?->getKey();

        if ($tokenId === null) {
            abort(401, 'Token sesi developer tidak tersedia.');
        }

        $context = DeveloperEmployeeContext::query()->updateOrCreate(
            ['token_id' => $tokenId],
            [
                'developer_user_id' => $developer->id,
                'employee_user_id' => $employee->id,
            ],
        );
        $attendance = $attendanceTokens->issue($employee);
        $context->setRelation('employee', $employee);

        return response()->json([
            'user' => $presenter->user($employee, true),
            'developer_context' => $this->contextPayload($context, $developer),
            'requires_employee_context' => false,
            'attendance' => $attendance,
        ]);
    }

    public function clear(Request $request, PresensiUserPresenter $presenter): JsonResponse
    {
        $developer = $request->user();
        $tokenId = $developer->currentAccessToken()?->getKey();

        if ($tokenId !== null) {
            DeveloperEmployeeContext::query()
                ->where('token_id', $tokenId)
                ->where('developer_user_id', $developer->id)
                ->delete();
        }

        return response()->json([
            'user' => $presenter->user($developer),
            'developer_context' => null,
            'requires_employee_context' => true,
            'attendance' => null,
        ]);
    }

    private function assertActiveSource(string $dbCode): void
    {
        $valid = PayrollApiSource::query()
            ->where('payroll_company_code', $dbCode)
            ->where('is_active', true)
            ->exists();

        abort_unless($valid, 422, 'Sumber attendance untuk db_code tersebut belum aktif.');
    }

    /**
     * @return array<string, mixed>
     */
    private function contextPayload(DeveloperEmployeeContext $context, User $developer): array
    {
        $employee = $context->employee;

        return [
            'developer' => [
                'id' => $developer->id,
                'name' => $developer->name,
                'email' => $developer->email,
            ],
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->name,
                'company_name' => $employee->company_name,
                'db_code' => $employee->db_code,
                'nip' => $employee->nip,
            ],
        ];
    }
}
