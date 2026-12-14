<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\Field;

/**
 * `data.session` of the connection events (`connecting`, `qr`, `connected`, `disconnected`): where
 * the session is after the change, read after it was stored. On a late event, `status` shows the
 * current state: compare `statusVersion`.
 */
final class SessionState
{
    /** One of {@see \WiApi\Enum\ConnectionStatus}, or a value a newer server added. */
    public readonly string $status;
    /** State before this event; equal to `status` when the event changed nothing. */
    public readonly string $previousStatus;
    public readonly ?string $statusAt;
    public readonly int $statusVersion;
    /** `business`, `personal` or `unknown`. */
    public readonly string $accountType;
    /** Raw platform name (`smba`, `android`, `iphone`...); null until reported. */
    public readonly ?string $accountPlatform;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $account = Field::array($data, 'account') ?? [];
        $this->status = Field::string($data, 'status') ?? '';
        $this->previousStatus = Field::string($data, 'previousStatus') ?? '';
        $this->statusAt = Field::string($data, 'statusAt');
        $this->statusVersion = Field::int($data, 'statusVersion') ?? 0;
        $this->accountType = Field::string($account, 'type') ?? 'unknown';
        $this->accountPlatform = Field::string($account, 'platform');
    }

    /**
     * @param array<mixed> $data the payload's `data`
     */
    public static function fromData(array $data): ?self
    {
        $session = Field::array($data, 'session');
        return $session === null ? null : new self($session);
    }
}
