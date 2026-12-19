<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayrollApiSource;
use App\Models\User;
use App\Support\TenantCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Ramsey\Uuid\Uuid;

class PayrollApiSourceController extends Controller
{
    public function index(): Response
    {
        $userCounts = User::query()
            ->selectRaw('db_code, COUNT(*) as total')
            ->groupBy('db_code')
            ->pluck('total', 'db_code');

        return Inertia::render('PayrollSourcesPage', [
            'sources' => PayrollApiSource::query()
                ->orderBy('tenant_code')
                ->get()
                ->map(fn (PayrollApiSource $source): array => [
                    ...$source->only([
                        'id',
                        'tenant_code',
                        'display_name',
                        'base_url',
                        'is_active',
                    ]),
                    'user_count' => (int) ($userCounts[$source->tenant_code] ?? 0),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        PayrollApiSource::query()->create($data);

        return back()->with('success', 'Sumber API payroll berhasil ditambahkan.');
    }

    public function update(Request $request, PayrollApiSource $payrollApiSource): RedirectResponse
    {
        $data = $this->validated($request, $payrollApiSource);
        $previousCode = $payrollApiSource->tenant_code;

        if ($previousCode !== $data['tenant_code'] && User::query()->where('db_code', $previousCode)->exists()) {
            throw ValidationException::withMessages([
                'tenant_code' => 'DB code yang masih dipakai user tidak dapat diubah. Nonaktifkan mapping lama atau pindahkan user terlebih dahulu.',
            ]);
        }

        if ($previousCode !== $data['tenant_code']) {
            $data['id'] = Uuid::uuid5(
                Uuid::NAMESPACE_URL,
                'presensi-api:'.$data['tenant_code'],
            )->toString();
        }

        $payrollApiSource->update($data);

        return back()->with('success', 'Sumber API payroll berhasil diperbarui.');
    }

    public function destroy(PayrollApiSource $payrollApiSource): RedirectResponse
    {
        if (User::query()->where('db_code', $payrollApiSource->tenant_code)->exists()) {
            throw ValidationException::withMessages([
                'source' => 'Mapping tidak dapat dihapus karena masih dipakai user. Nonaktifkan mapping tersebut.',
            ]);
        }

        $payrollApiSource->delete();

        return back()->with('success', 'Sumber API payroll berhasil dihapus.');
    }

    /**
     * @return array{tenant_code: string, display_name: string, base_url: string, is_active: bool}
     */
    private function validated(Request $request, ?PayrollApiSource $source = null): array
    {
        if ($request->filled('tenant_code')) {
            $request->merge([
                'tenant_code' => TenantCode::canonical((string) $request->input('tenant_code')),
            ]);
        }

        $data = $request->validate([
            'tenant_code' => [
                'required',
                'string',
                'max:50',
                'alpha_dash:ascii',
                Rule::in(TenantCode::all()),
                Rule::unique(PayrollApiSource::class, 'tenant_code')->ignore($source?->id),
            ],
            'display_name' => ['required', 'string', 'max:100'],
            'base_url' => ['required', 'url:http,https', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        return [
            ...$data,
            'display_name' => trim($data['display_name']),
            'base_url' => rtrim(trim($data['base_url']), '/'),
        ];
    }
}
