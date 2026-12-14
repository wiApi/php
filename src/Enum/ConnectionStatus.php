<?php

declare(strict_types=1);

namespace WiApi\Enum;

/** `status` of a session ({@see \WiApi\Session::status()}). The set is open: a newer server may add values. */
final class ConnectionStatus
{
    public const CREATED = 'created';
    public const CONNECTING = 'connecting';
    public const CONNECTED = 'connected';
    public const DISCONNECTED = 'disconnected';
    public const LOGGED_OUT = 'logged_out';
    public const PAUSED = 'paused';
}
