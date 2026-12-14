<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/** Typed `data` of the `connected` webhook event. */
final class Connected
{
    /**
     * @param string|null $platform Raw platform name (`smba`, `android`, `iphone`...)
     * @param string|null $accountType `business` or `personal`
     * @param string|null $at Instant of the transition (engine clock, ISO 8601)
     * @param bool|null $phoneChanged True when the connected number differs from the one the session had
     */
    public function __construct(
        public readonly ?string $phone = null,
        public readonly ?string $pushName = null,
        public readonly ?string $platform = null,
        public readonly ?string $accountType = null,
        public readonly ?string $at = null,
        public readonly ?SessionState $session = null,
        public readonly ?bool $phoneChanged = null,
        public readonly ?string $previousPhone = null,
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not a `connected` event
     */
    public static function fromEvent(array $event): self
    {
        $data = EventData::of($event, 'connected');
        return new self(
            Field::string($data, 'phone'),
            Field::string($data, 'pushName'),
            Field::string($data, 'platform'),
            Field::string($data, 'accountType'),
            Field::string($data, 'at'),
            SessionState::fromData($data),
            Field::bool($data, 'phoneChanged'),
            Field::string($data, 'previousPhone'),
        );
    }
}
