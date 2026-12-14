<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/** Typed `data` of the `qr` webhook event: a new QR code to scan (a fresh one about every 20 s). */
final class QrCode
{
    /**
     * @param string $code Text of the QR code (the field is `code`, not `qr`); render it as a QR or use `$qrImage`
     * @param string|null $qrImage The same QR as a PNG data URI
     */
    public function __construct(
        public readonly string $code,
        public readonly ?string $qrImage = null,
        public readonly ?string $at = null,
        public readonly ?SessionState $session = null,
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not a `qr` event
     */
    public static function fromEvent(array $event): self
    {
        $data = EventData::of($event, 'qr');
        return new self(
            Field::string($data, 'code') ?? '',
            Field::string($data, 'qrImage'),
            Field::string($data, 'at'),
            SessionState::fromData($data),
        );
    }
}
