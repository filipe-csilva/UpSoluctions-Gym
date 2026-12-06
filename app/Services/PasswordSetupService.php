<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PasswordSetupNotification;
use Illuminate\Support\Facades\Password;
use Throwable;

class PasswordSetupService
{
    /**
     * Send the first-access password setup link, reporting failures instead of aborting the registration.
     */
    public function send(User $user): bool
    {
        try {
            $user->notify(new PasswordSetupNotification(Password::broker()->createToken($user)));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }
}
