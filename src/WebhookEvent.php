<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Exception\WiException;
use WiApi\Internal\Field;

/**
 * The envelope of a webhook delivery: `{event, session_id, session?, session_metadata?, data, timestamp}`.
 *
 * `$event` is open: names a newer server adds still decode (see {@see \WiApi\Enum\WebhookEventType}).
 * `$data` is the raw payload; {@see WebhookEvent::payload()} turns it into the typed class of the event.
 */
final class WebhookEvent
{
    /**
     * @param array<mixed> $data
     * @param array{id: string, name: string, phone: string|null}|null $session The session that produced the event
     * @param array<string, string>|null $sessionMetadata The session's metadata when the event was sent
     *        (`[]` when unset, null on a server older than the field): route on it without a lookup
     * @param array<string, mixed> $raw The whole decoded body
     */
    public function __construct(
        public readonly string $event,
        public readonly string $sessionId,
        public readonly array $data,
        public readonly ?string $timestamp = null,
        public readonly ?array $session = null,
        public readonly ?array $sessionMetadata = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $event a parsed webhook body ({@see Webhook::parseEvent()})
     * @throws WiException when `event` is missing
     */
    public static function fromArray(array $event): self
    {
        if (!isset($event['event']) || !is_string($event['event'])) {
            throw new WiException('Webhook payload without event', 400, 'INVALID_PAYLOAD');
        }

        $session = Field::array($event, 'session');
        $metadata = Field::array($event, 'session_metadata');

        return new self(
            $event['event'],
            Field::string($event, 'session_id') ?? '',
            Field::array($event, 'data') ?? [],
            Field::string($event, 'timestamp'),
            $session === null ? null : [
                'id' => Field::string($session, 'id') ?? '',
                'name' => Field::string($session, 'name') ?? '',
                'phone' => Field::string($session, 'phone'),
            ],
            $metadata === null ? null : array_map('strval', array_filter($metadata, 'is_scalar')),
            $event,
        );
    }

    /**
     * The typed payload of this event, or null for an event without a typed class
     * (the data stays in `$data`).
     *
     * `message` / `message.sent` give {@see IncomingMessage}, `receipt` {@see Receipt}, `connecting`
     * {@see Connecting}, `connected` {@see Connected}, `disconnected` {@see Disconnected}, `qr`
     * {@see QrCode}, `pairing.failed` {@see PairingFailed}, `pairing.succeeded` {@see PairingSucceeded},
     * `poll.vote` {@see PollVote}, `account.security` {@see AccountSecurity}, `account.restricted`
     * {@see AccountRestricted}.
     *
     * @throws WiException when a required field of that payload is missing
     */
    public function payload(): ?object
    {
        return match ($this->event) {
            'message', 'message.sent' => IncomingMessage::fromEvent($this->raw),
            'receipt' => Receipt::fromEvent($this->raw),
            'connecting' => Connecting::fromEvent($this->raw),
            'connected' => Connected::fromEvent($this->raw),
            'disconnected' => Disconnected::fromEvent($this->raw),
            'qr' => QrCode::fromEvent($this->raw),
            'pairing.failed' => PairingFailed::fromEvent($this->raw),
            'pairing.succeeded' => PairingSucceeded::fromEvent($this->raw),
            'poll.vote' => PollVote::fromEvent($this->raw),
            'account.security' => AccountSecurity::fromEvent($this->raw),
            'account.restricted' => AccountRestricted::fromEvent($this->raw),
            default => null,
        };
    }
}
