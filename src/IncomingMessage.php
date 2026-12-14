<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\EventData;
use WiApi\Internal\Field;

/**
 * Typed `data` of the `message` and `message.sent` webhook events. `$raw` keeps the whole
 * payload, so a field a newer server adds stays reachable.
 */
final class IncomingMessage
{
    public readonly string $id;
    public readonly string $chat;
    /** Same as `chat`, for integrations written for other APIs. */
    public readonly ?string $chatId;
    /** Same as `chat`, for integrations written for other APIs. */
    public readonly ?string $remoteJid;
    /** Who sent the message. Always present, empty on some `message.sent` echoes. */
    public readonly string $sender;
    /** @deprecated Never sent; use `$sender`. */
    public readonly ?string $from;
    /** Sender's profile name. */
    public readonly ?string $pushName;
    public readonly bool $fromMe;
    /** Only on `fromMe`: device that sent it (0 is the phone). Absent when sent through the API. */
    public readonly ?int $senderDevice;
    public readonly ?bool $isGroup;
    /** One of {@see \WiApi\Enum\MessageType}, or a type a newer server added. */
    public readonly string $type;
    public readonly ?string $text;
    public readonly ?string $caption;
    public readonly ?string $mediaUrl;
    public readonly ?string $mimetype;
    public readonly ?string $filename;
    /** Audio: true for a voice note (push to talk). */
    public readonly ?bool $ptt;
    /** Voice notes, when the session transcribes them. */
    public readonly ?string $transcript;
    public readonly ?string $transcriptLanguage;
    public readonly ?float $latitude;
    public readonly ?float $longitude;
    /** Unix seconds. */
    public readonly int $timestamp;
    /** ID of the quoted message, when this is a reply. */
    public readonly ?string $replyTo;
    /** Author of the quoted message. */
    public readonly ?string $replyToParticipant;
    /** @var list<string>|null */
    public readonly ?array $mentions;
    /** `button_response`: the button the user tapped (`id` is the one you set when sending). @var array{id: string, text: string}|null */
    public readonly ?array $button;
    /** `list_response`: the row the user chose. @var array{rowId: string, title: string}|null */
    public readonly ?array $list;
    /** @var array{id: string, participant?: string}|null */
    public readonly ?array $quoted;
    /** @var array<mixed> */
    public readonly array $raw;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->id = Field::string($data, 'id') ?? '';
        $this->chat = Field::string($data, 'chat') ?? '';
        $this->chatId = Field::string($data, 'chatId');
        $this->remoteJid = Field::string($data, 'remoteJid');
        $this->sender = Field::string($data, 'sender') ?? '';
        $this->from = Field::string($data, 'from');
        $this->pushName = Field::string($data, 'pushName');
        $this->fromMe = Field::bool($data, 'fromMe') ?? false;
        $this->senderDevice = Field::int($data, 'senderDevice');
        $this->isGroup = Field::bool($data, 'isGroup');
        $this->type = Field::string($data, 'type') ?? '';
        $this->text = Field::string($data, 'text');
        $this->caption = Field::string($data, 'caption');
        $this->mediaUrl = Field::string($data, 'mediaUrl');
        $this->mimetype = Field::string($data, 'mimetype');
        $this->filename = Field::string($data, 'filename');
        $this->ptt = Field::bool($data, 'ptt');
        $this->transcript = Field::string($data, 'transcript');
        $this->transcriptLanguage = Field::string($data, 'transcriptLanguage');
        $this->latitude = Field::float($data, 'latitude');
        $this->longitude = Field::float($data, 'longitude');
        $this->timestamp = Field::int($data, 'timestamp') ?? 0;
        $this->replyTo = Field::string($data, 'replyTo');
        $this->replyToParticipant = Field::string($data, 'replyToParticipant');
        $this->mentions = Field::strings($data, 'mentions');

        $button = Field::array($data, 'button');
        $this->button = $button === null ? null : [
            'id' => Field::string($button, 'id') ?? '',
            'text' => Field::string($button, 'text') ?? '',
        ];
        $list = Field::array($data, 'list');
        $this->list = $list === null ? null : [
            'rowId' => Field::string($list, 'rowId') ?? '',
            'title' => Field::string($list, 'title') ?? '',
        ];
        $quoted = Field::array($data, 'quoted');
        if ($quoted === null) {
            $this->quoted = null;
        } else {
            $participant = Field::string($quoted, 'participant');
            $this->quoted = ['id' => Field::string($quoted, 'id') ?? ''] + ($participant === null ? [] : ['participant' => $participant]);
        }
        $this->raw = $data;
    }

    /**
     * @param array<string, mixed> $event a parsed webhook event ({@see Webhook::parseEvent()})
     * @throws Exception\WiException when it is not a `message` / `message.sent` event
     */
    public static function fromEvent(array $event): self
    {
        return new self(EventData::of($event, ['message', 'message.sent']));
    }
}
