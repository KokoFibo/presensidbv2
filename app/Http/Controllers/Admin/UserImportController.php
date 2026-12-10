<?php

namespace App\Http\Controllers\Admin;

use App\Actions\LegacyUsersSqlImporter;
use App\Http\Controllers\Controller;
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
}
