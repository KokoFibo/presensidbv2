<?php

namespace App\Http\Controllers;

use App\Support\EmployeeMigrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InternalEmployeeMigrationController extends Controller
{
    public function __construct(private readonly EmployeeMigrationService $migrations) {}

    public function preflight(Request $request): JsonResponse
    {
        return response()->json($this->migrations->preflight($this->validated($request)));
    }

    public function prepare(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Reservasi migrasi user berhasil disiapkan.',
            ...$this->migrations->prepare($this->validated($request)),
        ]);
    }

    public function commit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
        ]);

        return response()->json([
            'message' => 'User Presensi berhasil dipindahkan.',
            ...$this->migrations->commit($data['operation_id']),
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
        ]);

        return response()->json([
            'message' => 'Reservasi migrasi dibatalkan.',
            ...$this->migrations->cancel($data['operation_id']),
        ]);
    }

    public function rollback(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'expected_committed_hash' => ['required', 'string', 'size:64'],
        ]);

        return response()->json([
            'message' => 'User Presensi berhasil dikembalikan ke tenant sumber.',
            ...$this->migrations->rollback(
                $data['operation_id'],
                $data['expected_committed_hash'],
            ),
        ]);
    }

    public function status(string $operationId): JsonResponse
    {
        return response()->json($this->migrations->status($operationId));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'source_db_code' => ['required', 'string', 'max:50', Rule::in(['factoryv2', 'officev2', 'stiv2', 'baiv2'])],
            'target_db_code' => ['required', 'string', 'max:50', Rule::in(['factoryv2', 'officev2', 'stiv2', 'baiv2'])],
            'source_nip' => ['required', 'integer', 'min:1'],
            'target_nip' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'outsource' => ['required', 'integer', 'between:0,1'],
        ]);
    }
}
