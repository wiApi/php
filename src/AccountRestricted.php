<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/** Typed `data` of the `account.restricted` webhook event (snake_case on the wire). */
final class AccountRestricted
{
    /**
     * @param bool $isActive True while the restriction holds; false when it is lifted
     * @param int|null $endsAt Unix seconds of the end of the restriction; 0 when WhatsApp does not say
     * @param array<mixed> $raw The whole payload
     */
    public function __construct(
        public readonly bool $isActive,
        public readonly ?string $enforcementType = null,
        public readonly ?int $endsAt = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not an `account.restricted` event
     */
    public static function fromEvent(array $event): self
    {
        $data = EventData::of($event, 'account.restricted');
        return new self(
            Field::bool($data, 'is_active') ?? false,
            Field::string($data, 'enforcement_type'),
            Field::int($data, 'ends_at'),
            $data,
        );
    }
}
