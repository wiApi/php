<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** Disappearing-message durations of {@see \WiApi\Groups::setEphemeral()}, in seconds. */
final class GroupEphemeral
{
    public const OFF = 0;
    public const HOURS_24 = 86400;
    public const DAYS_7 = 604800;
    public const DAYS_90 = 7776000;

    public const ALL = [self::OFF, self::HOURS_24, self::DAYS_7, self::DAYS_90];
}
