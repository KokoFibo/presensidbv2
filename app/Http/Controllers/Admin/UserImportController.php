<?php

namespace App\Http\Controllers\Admin;

use App\Actions\LegacyUsersDatabaseImporter;
use App\Actions\LegacyUsersSqlImporter;
use App\Http\Controllers\Controller;
use App\Models\PayrollApiSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class UserImportController extends Controller
{
    public function create(LegacyUsersSqlImporter $importer): Response
    {
        return Inertia::render('UserImportPage', [
            'admin' => [
                'email' => config('services.bootstrap_admin.email'),
                'db_code' => config('services.bootstrap_admin.db_code'),
            ],
            'duplicates' => $importer->duplicates(),
            'sources' => PayrollApiSource::query()
                ->where('is_active', true)
                ->orderBy('payroll_company_code')
                ->get(['payroll_company_code', 'display_name', 'base_url'])
                ->map(fn (PayrollApiSource $source): array => [
                    'db_code' => $source->payroll_company_code,
                    'display_name' => $source->display_name,
                    'base_url' => $source->base_url,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(Request $request, LegacyUsersSqlImporter $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:sql', 'max:51200'],
        ]);

        try {
            $result = $importer->import(
                $request->file('file')->getRealPath(),
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'file' => 'Import gagal. Data lama tidak diubah.',
            ]);
        }

        Auth::loginUsingId($result['admin_id']);
        $request->session()->regenerate();

        return redirect()
            ->route('users.import.create')
            ->with('success', sprintf(
                '%d user berhasil diimpor. Duplikat NIP ditampilkan untuk dihapus manual. Developer %s pada db_code %s dibuat ulang.',
                $result['imported'],
                $result['admin_email'],
                $result['admin_db_code'],
            ));
    }

    public function database(
        Request $request,
        LegacyUsersDatabaseImporter $importer,
    ): RedirectResponse {
        try {
            $result = $importer->import();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'database' => 'Import dari database presensidb gagal. Data lama tidak diubah.',
            ]);
        }

        Auth::loginUsingId($result['admin_id']);
        $request->session()->regenerate();

        return redirect()
            ->route('users.import.create')
            ->with('success', sprintf(
                '%d user berhasil diimport dari database presensidb. Developer %s pada db_code %s dibuat ulang.',
                $result['imported'],
                $result['admin_email'],
                $result['admin_db_code'],
            ));
    }
}
