<?php

namespace App\Policies;

use App\Enums\Visibility;
use App\Models\Recognition;
use App\Models\User;

class RecognitionPolicy
{
    public function view(User $user, Recognition $recognition): bool
    {
        if ($user->id === $recognition->sender_id || $user->id === $recognition->recipient_id) {
            return true;
        }

        return match ($recognition->visibility) {
            Visibility::Company, Visibility::Profile => true,
            Visibility::Team => $user->team_id !== null && $user->team_id === $recognition->team_id,
            Visibility::Private => false,
        };
    }

    public function celebrate(User $user, Recognition $recognition): bool
    {
        return $user->id !== $recognition->sender_id && $this->view($user, $recognition);
    }
}
