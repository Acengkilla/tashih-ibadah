<?php

namespace App\Policies;

use App\Models\PracticeSession;
use App\Models\User;

class PracticeSessionPolicy
{
    public function view(?User $user, PracticeSession $session, ?string $guestToken = null): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }

        if ($session->user_id !== null) {
            return $user !== null && $user->id === $session->user_id;
        }

        if ($user !== null) {
            return false;
        }

        return $session->guest_token !== null
            && $session->guest_token !== ''
            && is_string($guestToken)
            && $guestToken !== ''
            && hash_equals($session->guest_token, $guestToken);
    }

    public function delete(?User $user, PracticeSession $session, ?string $guestToken = null): bool
    {
        return $this->view($user, $session, $guestToken);
    }
}
