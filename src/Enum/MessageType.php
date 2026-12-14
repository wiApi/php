<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `data.type` of the `message` and `message.sent` events. The set is open: a newer server may add types. */
final class MessageType
{
    public const TEXT = 'text';
    public const IMAGE = 'image';
    public const AUDIO = 'audio';
    public const VIDEO = 'video';
    public const DOCUMENT = 'document';
    public const STICKER = 'sticker';
    public const LOCATION = 'location';
    public const CONTACT = 'contact';
    public const POLL = 'poll';
    public const POLL_RESULT = 'poll_result';
    public const BUTTON_RESPONSE = 'button_response';
    public const LIST_RESPONSE = 'list_response';
    public const GROUP_INVITE = 'group_invite';
    public const EVENT = 'event';
    public const INTERACTIVE = 'interactive';
    public const UNDECRYPTABLE = 'undecryptable';
    public const REVOKED = 'revoked';
    public const UNKNOWN = 'unknown';
}
