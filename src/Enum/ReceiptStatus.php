<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `data.status` of the `receipt` event. Absent on receipt types that say nothing about delivery. */
final class ReceiptStatus
{
    public const DELIVERED = 'delivered';
    public const READ = 'read';
    public const PLAYED = 'played';
}
