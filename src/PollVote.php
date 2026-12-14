<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/** Typed `data` of the `poll.vote` webhook event. */
final class PollVote
{
    /**
     * @param string $pollId ID of the poll message
     * @param string $messageId ID of the vote message
     * @param int $timestamp Unix seconds
     * @param list<string> $selectedOptionHashes Hex SHA-256 of each chosen option; always present
     * @param list<string>|null $votes Names of the chosen options, when the options of the poll are known
     * @param string|null $error Only when the vote could not be decrypted
     */
    public function __construct(
        public readonly string $chat,
        public readonly string $sender,
        public readonly string $pollId,
        public readonly string $messageId,
        public readonly bool $fromMe,
        public readonly int $timestamp,
        public readonly array $selectedOptionHashes,
        public readonly ?array $votes = null,
        public readonly ?string $error = null,
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not a `poll.vote` event
     */
    public static function fromEvent(array $event): self
    {
        $data = EventData::of($event, 'poll.vote');
        return new self(
            Field::string($data, 'chat') ?? '',
            Field::string($data, 'sender') ?? '',
            Field::string($data, 'pollId') ?? '',
            Field::string($data, 'messageId') ?? '',
            Field::bool($data, 'fromMe') ?? false,
            Field::int($data, 'timestamp') ?? 0,
            Field::strings($data, 'selectedOptionHashes') ?? [],
            Field::strings($data, 'votes'),
            Field::string($data, 'error'),
        );
    }
}
