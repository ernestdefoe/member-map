<?php

namespace ErnestDefoe\MemberMap\Integrations;

use Flarum\User\User;

/** The address of a member's picture. Without Gravatar: the one they uploaded, or null for their initial. */
class Pictures
{
    public function of(User $user): ?string
    {
        return $user->avatar_url;
    }
}
