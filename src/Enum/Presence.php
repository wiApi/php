<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `presence` of {@see \WiApi\Session::presence()}. */
final class Presence
{
    public const COMPOSING = 'composing';
    public const RECORDING = 'recording';
    public const PAUSED = 'paused';
}
