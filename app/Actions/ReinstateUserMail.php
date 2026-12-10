<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReinstateUserMail extends Mailable
{
    public string $loginUrl;

    public function __construct(
        public User $user,
        public string $temporaryPassword,
        public string $dbCode,
    ) {
        $this->loginUrl = (string) config('services.presensi.login_url');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Akun presensi Anda telah diaktifkan kembali');
    }

    public function content(): Content
    {
        return new Content(view: 'reinstate-user-email');
    }
}
