<?php

namespace App\Policies;

use App\Models\AiConversation;
use App\Models\User;

class AiConversationPolicy
{
    public function view(User $user, AiConversation $conversation): bool
    {
        return $user->belongsToOrganization($conversation->organization_id);
    }

    public function update(User $user, AiConversation $conversation): bool
    {
        return $user->belongsToOrganization($conversation->organization_id)
            && ($conversation->user_id === $user->id || ($user->roleInOrganization($conversation->organization_id)?->canManageOrganization() ?? false));
    }

    public function delete(User $user, AiConversation $conversation): bool
    {
        return $this->update($user, $conversation);
    }
}
