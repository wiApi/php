<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `role` of a member in {@see \WiApi\Groups::participantsDetailed()}. The set is open. */
final class GroupRole
{
    public const PARTICIPANT = 'participant';
    public const ADMIN = 'admin';
    public const SUPERADMIN = 'superadmin';
}
