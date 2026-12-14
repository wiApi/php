<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** Who can add members to a group ({@see \WiApi\Groups::setMemberAddMode()}). */
final class MemberAddMode
{
    /** Only admins. */
    public const ADMIN_ADD = 'admin_add';
    public const ALL_MEMBER_ADD = 'all_member_add';
}
