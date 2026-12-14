<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `action` of {@see \WiApi\Groups::updateParticipants()}. */
final class ParticipantAction
{
    public const ADD = 'add';
    public const REMOVE = 'remove';
    public const PROMOTE = 'promote';
    public const DEMOTE = 'demote';
}
