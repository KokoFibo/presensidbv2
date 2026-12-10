<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeDeletedUsers
{
    public function handle(): int
    {
        $purged = 0;

        User::onlyTrashed()
            ->whereNotNull('purge_after_at')
            ->where('purge_after_at', '<=', now())
            ->lazyById(100)
            ->each(function (User $user) use (&$purged): void {
                DB::transaction(function () use ($user): void {
                    $user->tokens()->delete();
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                    DB::table('password_reset_tokens')->where('email', $user->email)->delete();

                    if (Schema::hasTable('passkeys')) {
                        DB::table('passkeys')->where('user_id', $user->id)->delete();
                    }

                    $user->forceDelete();
                });

                $purged++;
            });

        return $purged;
    }
}
