<?php

namespace App\Policies;

use App\Models\RecognitionTrigger;
use App\Models\User;

class RecognitionTriggerPolicy
{
    /**
     * Triggers are a manager's tool: only the person's manager sees them.
     */
    public function view(User $user, RecognitionTrigger $trigger): bool
    {
        return $user->manages($trigger->user);
    }

    public function update(User $user, RecognitionTrigger $trigger): bool
    {
        return $this->view($user, $trigger) && $trigger->resolved_at === null;
    }
}
