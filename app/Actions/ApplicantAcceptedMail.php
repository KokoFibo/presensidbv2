<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicantAcceptedMail extends Mailable
{
    public const LOGIN_URL = 'https://presensiv2.yifang.co.id';

    public string $loginUrl;
    public string $companyName;

    public function __construct(
        public User $user,
        public string $temporaryPassword,
        public string $dbCode,
    ) {
        $this->loginUrl = self::LOGIN_URL;
        $this->companyName = filled($user->company_name)
            ? trim((string) $user->company_name)
            : (string) config('app.name', 'Yifang');
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Selamat Bergabung di {$this->companyName}– Informasi Akun Presensi V2");
    }

    public function content(): Content
    {
        return new Content(view: 'applicant-accepted-email');
    }
}
