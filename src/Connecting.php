<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/** Typed `data` of the `connecting` webhook event. */
final class Connecting
{
    /**
     * @param string|null $at Instant of the transition (engine clock, ISO 8601)
     * @param SessionState|null $session Where the session is after this event
     */
    public function __construct(
        public readonly ?string $at = null,
        public readonly ?SessionState $session = null,
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not a `connecting` event
     */
    public static function fromEvent(array $event): self
    {
        $data = EventData::of($event, 'connecting');
        return new self(Field::string($data, 'at'), SessionState::fromData($data));
    }
}
