<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/** Typed `data` of the `account.security` webhook event: what changed on the session's own WhatsApp account. */
final class AccountSecurity
{
    /**
     * @param string $kind One of {@see \WiApi\Enum\AccountSecurityKind}, or a value a newer server added: ignore the ones you do not know
     * @param string $origin Who made the change: `wi`, `other_device` or `whatsapp`
     * @param string $at ISO 8601 UTC
     * @param array<mixed>|null $detail Depends on `kind`, e.g. `device`, `hosted`, `via` on `device_linked`
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $origin,
        public readonly string $at,
        public readonly ?array $detail = null,
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not an `account.security` event
     */
    public static function fromEvent(array $event): self
    {
        $data = EventData::of($event, 'account.security');
        return new self(
            Field::string($data, 'kind') ?? '',
            Field::string($data, 'origin') ?? '',
            Field::string($data, 'at') ?? '',
            Field::array($data, 'detail'),
        );
    }
}
