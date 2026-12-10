<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('DashboardPage', [
            'stats' => [
                'total_users' => User::query()->count(),
                'companies' => User::query()->whereNotNull('company_name')->distinct()->count('company_name'),
                'incomplete_profiles' => User::query()
                    ->where(fn ($query) => $query->whereNull('email')->orWhereNull('company_name'))
                    ->count(),
            ],
            'recentUsers' => User::query()
                ->latest('updated_at')
                ->limit(8)
                ->get(['id', 'name', 'email', 'company_name', 'db_code', 'role', 'updated_at']),
        ]);
    }
}
