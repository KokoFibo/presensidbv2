<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                ->orderBy('db_code')
                ->pluck('db_code'),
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
}
