<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `data.kind` of the `account.security` event. The set is open: ignore the ones you do not know. */
final class AccountSecurityKind
{
    public const PROFILE_PICTURE_CHANGED = 'profile_picture_changed';
    public const PROFILE_PICTURE_REMOVED = 'profile_picture_removed';
    public const PROFILE_NAME_CHANGED = 'profile_name_changed';
    public const BUSINESS_NAME_CHANGED = 'business_name_changed';
    public const ABOUT_CHANGED = 'about_changed';
    public const DEVICE_REMOVED = 'device_removed';
    public const SESSION_REPLACED = 'session_replaced';
    public const DEVICE_LINKED = 'device_linked';
    public const DEVICE_UNLINKED = 'device_unlinked';
}
