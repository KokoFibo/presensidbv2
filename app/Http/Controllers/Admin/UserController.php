<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayrollApiSource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $company = trim((string) $request->query('company', ''));
        $dbCode = trim((string) $request->query('db_code', ''));
        $incompleteOnly = $request->boolean('incomplete');
        $sortableColumns = ['name', 'nip', 'email', 'company_name', 'db_code', 'role', 'outsource'];
        $requestedSort = (string) $request->query('sort', 'updated_at');
        $sort = in_array($requestedSort, $sortableColumns, true) ? $requestedSort : 'updated_at';
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($company !== '', fn ($query) => $query->where('company_name', $company))
            ->when($dbCode !== '', fn ($query) => $query->where('db_code', $dbCode))
            ->when($incompleteOnly, function ($query): void {
                $query->where(function ($query): void {
                    $query->whereNull('email')
                        ->orWhere('email', '')
                        ->orWhereNull('company_name')
                        ->orWhere('company_name', '');
                });
            })
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('UsersPage', [
            'users' => $users,
            'companies' => User::query()
                ->whereNotNull('company_name')
                ->distinct()
                ->orderBy('company_name')
                ->pluck('company_name'),
            'dbCodes' => User::query()
                ->whereNotNull('db_code')
                ->where('db_code', '!=', '')
                ->distinct()
                ->pluck('db_code')
                ->merge(
                    PayrollApiSource::query()
                        ->whereNotNull('tenant_code')
                        ->where('tenant_code', '!=', '')
                        ->pluck('tenant_code'),
                )
                ->unique()
                ->sort()
                ->values(),
            'filters' => [
                'search' => $search,
                'company' => $company,
                'db_code' => $dbCode,
                'incomplete' => $incompleteOnly,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'Akun yang sedang digunakan tidak dapat dihapus.');

        $user->forceDelete();

        return back()->with('success', 'User berhasil dihapus.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        $data['email_verified_at'] = now();

        User::query()->create($data);

        return back()->with('success', 'User berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validatedData($request, $user);

        if ($request->user()->is($user) && (
            ! $data['is_active']
            || (int) $data['role'] < 8
        )) {
            throw ValidationException::withMessages([
                'role' => 'Akun developer yang sedang digunakan tetap harus aktif dan memiliki role developer.',
            ]);
        }

        $passwordChanged = filled($data['password'] ?? null);
        if (! $passwordChanged) {
            unset($data['password']);
        }

        $emailChanged = mb_strtolower((string) $user->email) !== $data['email'];
        $accessChanged = $passwordChanged
            || ! $data['is_active']
            || (int) $user->role !== (int) $data['role'];

        if ($emailChanged) {
            $data['email_verified_at'] = now();
        }

        DB::transaction(function () use ($user, $data, $accessChanged): void {
            $user->update($data);

            if ($accessChanged) {
                $user->tokens()->delete();
            }
        });

        return back()->with('success', 'User berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?User $user = null): array
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'db_code' => mb_strtolower(trim((string) $request->input('db_code'))),
            'company_name' => filled($request->input('company_name'))
                ? trim((string) $request->input('company_name'))
                : null,
            'language' => trim((string) $request->input('language', 'Id')) ?: 'Id',
        ]);

        $passwordRules = $user === null
            ? ['required', 'string', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()]
            : ['nullable', 'string', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($user?->id),
            ],
            'password' => $passwordRules,
            'company_name' => ['nullable', 'string', 'max:255'],
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => [
                'required',
                'integer',
                'min:1',
                Rule::unique(User::class, 'nip')
                    ->where(fn ($query) => $query->where('db_code', mb_strtolower(trim((string) $request->input('db_code')))))
                    ->ignore($user?->id),
            ],
            'role' => ['required', 'integer', Rule::in(User::ROLES)],
            'language' => ['required', 'string', 'max:16'],
            'outsource' => ['required', 'integer', 'between:0,1'],
            'is_active' => ['required', 'boolean'],
            'must_change_password' => ['required', 'boolean'],
        ]);
    }
}
