<?php

namespace App\Actions;

use App\Models\User;

class PresensiUserPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function user(User $user, bool $developerContext = false): array
    {
        $payload = $user->toArray();

        if ($developerContext) {
            $payload['must_change_password'] = false;
        }

        return [
            ...$payload,
            'initials' => $user->initials(),
            'role_label' => match (true) {
                $user->isDeveloper() => 'Developer',
                (int) $user->role >= 5 => 'Administrator',
                default => 'Karyawan',
            },
            'is_developer' => $user->isDeveloper(),
        ];
    }
}
