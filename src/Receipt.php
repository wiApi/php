<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/**
 * Typed `data` of the `receipt` webhook event. One receipt can acknowledge several messages
 * (`messageIds`); in groups there is one receipt per participant.
 */
final class Receipt
{
    /**
     * @param string|null $status One of {@see \WiApi\Enum\ReceiptStatus}; absent on receipt types that say nothing about delivery
     * @param string $rawType Raw WhatsApp receipt type (`""` delivered, `sender`, `read`, `read-self`, `played`, `played-self`, `retry`, ...); `$type` carries the same value
     * @param string $sender Who produced the receipt: the contact, or a group participant
     * @param list<string> $messageIds
     * @param int $timestamp Unix seconds
     * @param bool $isFromMe The receipt came from another device of your own account
     * @param bool $messageFromMe The acknowledged messages were sent by you: only these update the status of sent messages
     * @param string|null $messageSender Author of the acknowledged messages when it is not you (group reads)
     */
    public function __construct(
        public readonly ?string $status,
        public readonly string $rawType,
        public readonly string $type,
        public readonly string $chat,
        public readonly string $sender,
        public readonly array $messageIds,
        public readonly int $timestamp,
        public readonly bool $isFromMe,
        public readonly bool $messageFromMe,
        public readonly ?string $messageSender = null,
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not a `receipt` event
     */
    public static function fromEvent(array $event): self
    {
        $data = EventData::of($event, 'receipt');
        return new self(
            Field::string($data, 'status'),
            Field::string($data, 'rawType') ?? '',
            Field::string($data, 'type') ?? '',
            Field::string($data, 'chat') ?? '',
            Field::string($data, 'sender') ?? '',
            Field::strings($data, 'messageIds') ?? [],
            Field::int($data, 'timestamp') ?? 0,
            Field::bool($data, 'isFromMe') ?? false,
            Field::bool($data, 'messageFromMe') ?? false,
            Field::string($data, 'messageSender'),
        );
    }
}
