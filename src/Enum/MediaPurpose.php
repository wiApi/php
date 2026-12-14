<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `purpose` of a media upload ({@see \WiApi\Media::createUpload()}). */
final class MediaPurpose
{
    public const MESSAGE = 'message';
    public const STATUS = 'status';
    public const PROFILE_PHOTO = 'profile_photo';
    public const GROUP_PHOTO = 'group_photo';
    public const CHANNEL = 'channel';
    public const CHATBOT_ASSET = 'chatbot_asset';
}
