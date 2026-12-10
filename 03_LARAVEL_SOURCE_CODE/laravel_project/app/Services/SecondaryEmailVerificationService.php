<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VerifySecondaryEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

class SecondaryEmailVerificationService
{
    public function send(User $user): void
    {
        $verificationUrl = URL::temporarySignedRoute(
            'employee.secondary-email.verify',
            now()->addHours(24),
            [
                'employee' => $user->id,
                'hash' => sha1($user->secondary_email),
            ],
        );

        Notification::route('mail', $user->secondary_email)
            ->notify(new VerifySecondaryEmail($verificationUrl));
    }
}
