<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `status` of a {@see \WiApi\Model\Media}. The set is open. */
final class MediaStatus
{
    public const PENDING_UPLOAD = 'pending_upload';
    public const READY = 'ready';
    public const FAILED = 'failed';
    public const DELETED = 'deleted';
}
