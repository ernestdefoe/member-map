<?php

namespace ErnestDefoe\MemberMap\Integrations;

use Flarum\User\User;
use IanM\Gravatar\Gravatar;

/**
 * With Gravatar (ianm-gravatar): the picture its settings choose, the same one
 * the user resource hands out as avatarUrl. It reads only the row that is
 * already loaded, so it adds no query per member.
 */
class GravatarPictures extends Pictures
{
    public function __construct(private readonly Gravatar $gravatar)
    {
    }

    public function of(User $user): ?string
    {
        return $this->gravatar->usesGravatar($user) ? $this->gravatar->getForUser($user) : parent::of($user);
    }
}
