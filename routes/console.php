<?php

use App\Actions\PurgeDeletedUsers;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:purge-deleted', function (): void {
    $purged = app(PurgeDeletedUsers::class)->handle();
    $this->info("{$purged} akun lama dihapus permanen.");
})->purpose('Permanently purge users whose undo period has expired');

Schedule::command('users:purge-deleted')
    ->everyMinute()
    ->withoutOverlapping();
