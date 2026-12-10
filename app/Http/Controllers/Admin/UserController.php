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
        $incompleteOnly = $request->boolean('incomplete');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($company !== '', fn ($query) => $query->where('company_name', $company))
            ->when($incompleteOnly, function ($query): void {
                $query->where(function ($query): void {
                    $query->whereNull('email')
                        ->orWhere('email', '')
                        ->orWhereNull('company_name')
                        ->orWhere('company_name', '');
                });
            })
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('UsersPage', [
            'users' => $users,
            'companies' => User::query()
                ->whereNotNull('company_name')
                ->distinct()
                ->orderBy('company_name')
                ->pluck('company_name'),
            'filters' => [
                'search' => $search,
                'company' => $company,
                'incomplete' => $incompleteOnly,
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
