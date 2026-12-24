<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeveloperEmployeeContextController;
use App\Http\Controllers\InternalApplicantProvisioningController;
use App\Http\Controllers\InternalBlacklistRecoveryController;
use App\Http\Controllers\InternalEmploymentLifecycleController;
use App\Http\Controllers\InternalEmployeeMigrationController;
use App\Http\Controllers\InternalReinstatementController;
use App\Http\Controllers\InternalWorkflowRoleController;
use App\Http\Controllers\PresensiProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/internal')
    ->middleware(['presensi.service', 'throttle:api'])
    ->group(function (): void {
        Route::post('/applicant-provisioning', [InternalApplicantProvisioningController::class, 'store'])
            ->name('api.internal.applicant-provisioning.store');
        Route::post('/applicant-provisioning/remove', [InternalApplicantProvisioningController::class, 'destroy'])
            ->name('api.internal.applicant-provisioning.destroy');
        Route::post('/employees/deactivate', [InternalEmploymentLifecycleController::class, 'deactivate'])
            ->name('api.internal.employees.deactivate');
        Route::post('/employees/recreate-blacklisted', InternalBlacklistRecoveryController::class)
            ->name('api.internal.employees.recreate-blacklisted');
        Route::post('/employees/update-email', [InternalEmploymentLifecycleController::class, 'updateEmail'])
            ->name('api.internal.employees.update-email');
        Route::post('/reinstatements', InternalReinstatementController::class)
            ->name('api.internal.reinstatements.store');
        Route::post('/users/workflow-role', InternalWorkflowRoleController::class)
            ->name('api.internal.users.workflow-role');
        Route::post('/users/workflow-roles/bulk', [InternalWorkflowRoleController::class, 'bulk'])
            ->name('api.internal.users.workflow-roles.bulk');
    });

Route::prefix('v1/internal/employee-migrations')
    ->middleware(['presensi.migration', 'throttle:api'])
    ->group(function (): void {
        Route::post('/preflight', [InternalEmployeeMigrationController::class, 'preflight'])
            ->name('api.internal.employee-migrations.preflight');
        Route::post('/prepare', [InternalEmployeeMigrationController::class, 'prepare'])
            ->name('api.internal.employee-migrations.prepare');
        Route::post('/commit', [InternalEmployeeMigrationController::class, 'commit'])
            ->name('api.internal.employee-migrations.commit');
        Route::post('/cancel', [InternalEmployeeMigrationController::class, 'cancel'])
            ->name('api.internal.employee-migrations.cancel');
        Route::post('/rollback', [InternalEmployeeMigrationController::class, 'rollback'])
            ->name('api.internal.employee-migrations.rollback');
        Route::get('/{operationId}', [InternalEmployeeMigrationController::class, 'status'])
            ->name('api.internal.employee-migrations.status');
    });

Route::middleware('throttle:api-login')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->name('api.login');
    Route::post('/v1/auth/login', [AuthController::class, 'login'])->name('api.v1.auth.login');
    Route::post('/v1/auth/forgot-password', [AuthController::class, 'forgotPassword'])
        ->name('api.v1.auth.forgot-password');
    Route::post('/v1/auth/reset-password', [AuthController::class, 'resetPassword'])
        ->name('api.v1.auth.reset-password');
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('api.password.change');
    Route::post('/v1/auth/change-password', [AuthController::class, 'changePassword'])
        ->name('api.v1.auth.change-password');
    Route::get('/user', fn (Request $request) => $request->user())->name('api.user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::post('/v1/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
    Route::put('/profile/password', [PresensiProfileController::class, 'updatePassword'])
        ->name('api.profile.password');
});

Route::middleware(['auth:sanctum', 'developer.context', 'throttle:api'])->group(function (): void {
    Route::get('/v1/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
    Route::post('/v1/auth/attendance-session', [AuthController::class, 'refreshAttendance'])
        ->name('api.v1.auth.attendance-session');
    Route::get('/profile', [PresensiProfileController::class, 'show'])
        ->name('api.profile.show');
    Route::patch('/profile', [PresensiProfileController::class, 'update'])
        ->name('api.profile.update');
});

Route::prefix('v1/developer')
    ->middleware(['auth:sanctum', 'api.ability', 'developer', 'throttle:api'])
    ->group(function (): void {
        Route::get('/companies', [DeveloperEmployeeContextController::class, 'companies'])
            ->name('api.v1.developer.companies');
        Route::get('/employees', [DeveloperEmployeeContextController::class, 'employees'])
            ->name('api.v1.developer.employees');
        Route::post('/employee-context', [DeveloperEmployeeContextController::class, 'select'])
            ->name('api.v1.developer.employee-context.store');
        Route::delete('/employee-context', [DeveloperEmployeeContextController::class, 'clear'])
            ->name('api.v1.developer.employee-context.destroy');
    });

Route::middleware(['auth:sanctum', 'api.ability', 'api.manager', 'throttle:api'])->group(function (): void {
    Route::post('/create-user', [UserController::class, 'store'])->name('api.users.store');
    Route::post('/update-user-data', [UserController::class, 'updateUserData'])->name('api.users.update');
    Route::post('/update-email', [UserController::class, 'updateEmail'])->name('api.users.update-email');
    Route::post('/reset-password', [UserController::class, 'resetPassword'])->name('api.users.reset-password');
    Route::delete('/user', [UserController::class, 'destroy'])->name('api.users.destroy');
});
