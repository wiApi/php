<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `action` of {@see \WiApi\Groups::updateJoinRequests()}. */
final class JoinRequestAction
{
    public const APPROVE = 'approve';
    public const REJECT = 'reject';
}
