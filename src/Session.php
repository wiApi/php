<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\Field;

class Session
{
    /** Extra time on top of `wait` before a long poll is given up, in seconds. */
    private const LONG_POLL_MARGIN = 10;

    /** Group routes of this session. */
    public readonly Groups $groups;
    /** Webhook registrations of this session. */
    public readonly Webhooks $webhooks;

    public function __construct(
        public readonly string $id,
        private readonly Wi $client,
    ) {
        $this->groups = new Groups($id, $client);
        $this->webhooks = new Webhooks($id, $client);
    }

    // ─── Internal helpers ──────────────────────────────────────────────────────

    /** The session ID (or name) is one path segment: a name may hold spaces, `/`, `?`, `–`, emoji. */
    private function path(string $suffix): string
    {
        return '/sessions/' . rawurlencode($this->id) . $suffix;
    }

    /** @return array<mixed> */
    private function get(string $suffix): array
    {
        return $this->client->request('GET', $this->path($suffix));
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<mixed>
     */
    private function post(string $suffix, ?array $body = null, ?string $idempotencyKey = null): array
    {
        return $this->client->request('POST', $this->path($suffix), $body, idempotencyKey: $idempotencyKey);
    }

    /**
     * A send under `/sessions/{id}/messages/send-*`.
     *
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    private function send(string $kind, array $body, ?string $idempotencyKey): array
    {
        return self::messageResponse($this->post('/messages/send-' . $kind, Field::compact($body), $idempotencyKey));
    }

    /**
     * A route outside `/sessions/{id}` (`/chat/send/*`, `/chat/delete`, `/user/check`): the session
     * goes in the `session_id` query parameter, which the API reads like `x-instance`.
     *
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    private function chat(string $path, array $body, ?string $idempotencyKey = null): array
    {
        return $this->client->request('POST', $path, Field::compact($body), instance: $this->id, idempotencyKey: $idempotencyKey);
    }

    /**
     * `messageId` and `id` carry the same value: fill each from the other.
     *
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private static function messageResponse(array $data): array
    {
        $id = $data['messageId'] ?? $data['messageid'] ?? $data['id'] ?? '';
        $data['messageId'] = $id;
        $data['id'] = $data['id'] ?? $id;
        return $data;
    }

    /**
     * Media sends take exactly one source.
     *
     * @throws \InvalidArgumentException
     */
    private static function mediaSource(?string $url, ?string $mediaId): void
    {
        if (($url === null) === ($mediaId === null)) {
            throw new \InvalidArgumentException('wi-api: pass exactly one of url or mediaId');
        }
    }

    // ─── Session lifecycle ─────────────────────────────────────────────────────

    /**
     * Current session status. With `$wait` (1 to 50 s) it becomes a long poll: it answers as soon
     * as `statusVersion` passes `$since` or the status changes, or at the end of the wait with
     * `changed: false`. The request timeout is raised to cover the wait.
     *
     * @example
     * $version = $session->status()['statusVersion'];
     * $next = $session->status(wait: 30, since: $version);
     *
     * @param int|null $wait Seconds (1 to 50) to wait for a change
     * @param int|null $since Last `statusVersion` you know
     * @return array{connected: bool, phone?: string, pushName?: string, status: string, paused: bool,
     *               canSend: bool, canSendReason?: string|null, statusVersion: int, changed: bool,
     *               account?: array{type: string, platform: string|null},
     *               lastPairing?: array{method: string, result: string, reason?: string, at: string}|null,
     *               lastDisconnect?: array{reason: string, at: string, code?: int, detail?: string, retryAfterSeconds?: int}|null}
     *         `status` is one of {@see \WiApi\Enum\ConnectionStatus} or a value a newer server adds
     */
    public function status(?int $wait = null, ?int $since = null): array
    {
        $timeout = $wait === null ? null : max($this->client->timeout, $wait + self::LONG_POLL_MARGIN);
        return $this->client->request('GET', $this->path('/status'), query: [
            'wait' => $wait,
            'since' => $since,
        ], timeout: $timeout);
    }

    /**
     * Current QR code: `qr` (pairing string), `qrImage` (PNG data URI) and the connection state behind it.
     *
     * @return array{qr?: string, qrImage?: string, status?: string, connected?: bool, phone?: string}
     */
    public function qr(): array
    {
        return $this->get('/qr');
    }

    /**
     * Start the connection flow. Waits for the first QR when the number is not paired yet.
     *
     * @return array{success: bool, qr?: string}
     */
    public function connect(): array
    {
        return $this->post('/connect');
    }

    /**
     * Disconnect from WhatsApp (keeps session keys).
     *
     * @return array{success?: bool}
     */
    public function disconnect(): array
    {
        return $this->post('/disconnect');
    }

    /**
     * Logout and delete session keys.
     *
     * @return array{success?: bool}
     */
    public function logout(): array
    {
        return $this->post('/logout');
    }

    /**
     * Durable pause: survives restarts and turns off automatic reconnection.
     *
     * @return array{success: bool, paused: bool}
     */
    public function pause(): array
    {
        return $this->post('/pause');
    }

    /**
     * Clear the pause and reconnect. `qr` only comes when the number needs pairing.
     *
     * @return array{success: bool, paused: bool, qr?: string}
     */
    public function resume(): array
    {
        return $this->post('/resume');
    }

    /**
     * Pair with a phone number instead of scanning QR.
     * Returns an 8-character pairing code to enter on the phone (`code` and `pairCode` hold the same value).
     *
     * @return array{success?: bool, code: string, pairCode: string}
     */
    public function pairPhone(string $phone): array
    {
        return $this->post('/pairphone', ['phone' => $phone]);
    }

    // ─── Send ──────────────────────────────────────────────────────────────────
    // Every send returns the decoded answer: `messageId` and `id` (same value), `success`, and
    // `replayed: true` when the answer is the stored one of an earlier send with the same
    // `$idempotencyKey` (up to 255 characters, valid 24 h: repeating a send that timed out is safe;
    // the same key with another body fails with `422 idempotency_conflict`).

    /**
     * Send a text message.
     *
     * @param string|null $quoted Deprecated, use `$replyTo`: sent as `replyTo`, and `$replyTo` wins when both are given
     * @param list<string>|null $mentions JIDs to mention. Omitted: each `@<phone>` in the text becomes a mention in groups
     * @param bool|null $mentionAll true mentions the whole group (@all). Groups only
     * @param string|null $replyTo ID of the message being replied to
     * @param bool|null $linkPreview false disables the preview card of the first link
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendText(
        string $to,
        string $text,
        ?string $quoted = null,
        ?array $mentions = null,
        ?bool $mentionAll = null,
        ?string $replyTo = null,
        ?bool $linkPreview = null,
        ?string $idempotencyKey = null,
    ): array {
        return $this->send('text', [
            'to' => $to,
            'text' => $text,
            'mentions' => $mentions,
            'mentionAll' => $mentionAll,
            'replyTo' => $replyTo ?? $quoted,
            'linkPreview' => $linkPreview,
        ], $idempotencyKey);
    }

    /**
     * Send an image by `$url` (public URL or base64 data URI) or `$mediaId` (see {@see Media::upload()}).
     *
     * @param list<string>|null $mentions
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendImage(
        string $to,
        ?string $url = null,
        ?string $caption = null,
        ?string $mediaId = null,
        ?string $replyTo = null,
        ?array $mentions = null,
        ?bool $mentionAll = null,
        ?string $idempotencyKey = null,
    ): array {
        self::mediaSource($url, $mediaId);
        return $this->send('image', [
            'to' => $to,
            'url' => $url,
            'mediaId' => $mediaId,
            'caption' => $caption,
            'mentions' => $mentions,
            'mentionAll' => $mentionAll,
            'replyTo' => $replyTo,
        ], $idempotencyKey);
    }

    /**
     * Send an audio by `$url` or `$mediaId`.
     *
     * @param bool $ptt Send as voice note (push-to-talk)
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendAudio(
        string $to,
        ?string $url = null,
        bool $ptt = false,
        ?string $mediaId = null,
        ?string $replyTo = null,
        ?string $idempotencyKey = null,
    ): array {
        self::mediaSource($url, $mediaId);
        return $this->send('audio', [
            'to' => $to,
            'url' => $url,
            'mediaId' => $mediaId,
            'ptt' => $ptt,
            'replyTo' => $replyTo,
        ], $idempotencyKey);
    }

    /**
     * Send a video by `$url` or `$mediaId`.
     *
     * @param list<string>|null $mentions
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendVideo(
        string $to,
        ?string $url = null,
        ?string $caption = null,
        ?string $mediaId = null,
        ?string $replyTo = null,
        ?array $mentions = null,
        ?bool $mentionAll = null,
        ?string $idempotencyKey = null,
    ): array {
        self::mediaSource($url, $mediaId);
        return $this->send('video', [
            'to' => $to,
            'url' => $url,
            'mediaId' => $mediaId,
            'caption' => $caption,
            'mentions' => $mentions,
            'mentionAll' => $mentionAll,
            'replyTo' => $replyTo,
        ], $idempotencyKey);
    }

    /**
     * Send a document/file by `$url` or `$mediaId`.
     *
     * @param string|null $filename Name shown to the recipient; the right extension is added when missing
     * @param string|null $mimetype Only used when the type cannot be detected from the content
     * @param list<string>|null $mentions
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendDocument(
        string $to,
        ?string $url = null,
        ?string $filename = null,
        ?string $caption = null,
        ?string $mediaId = null,
        ?string $mimetype = null,
        ?string $replyTo = null,
        ?array $mentions = null,
        ?bool $mentionAll = null,
        ?string $idempotencyKey = null,
    ): array {
        self::mediaSource($url, $mediaId);
        return $this->send('document', [
            'to' => $to,
            'url' => $url,
            'mediaId' => $mediaId,
            'filename' => $filename,
            'caption' => $caption,
            'mimetype' => $mimetype,
            'mentions' => $mentions,
            'mentionAll' => $mentionAll,
            'replyTo' => $replyTo,
        ], $idempotencyKey);
    }

    /**
     * Send a location pin.
     *
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendLocation(
        string $to,
        float $latitude,
        float $longitude,
        ?string $title = null,
        ?string $address = null,
        ?string $idempotencyKey = null,
    ): array {
        return $this->send('location', [
            'to' => $to,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'title' => $title,
            'address' => $address,
        ], $idempotencyKey);
    }

    /**
     * Send a contact card.
     *
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendContact(string $to, string $contactName, string $contactNumber, ?string $idempotencyKey = null): array
    {
        return $this->send('contact', [
            'to' => $to,
            'contactName' => $contactName,
            'contactNumber' => $contactNumber,
        ], $idempotencyKey);
    }

    /**
     * Send a sticker by `$url` or `$mediaId`.
     *
     * @param list<string>|null $emojis Up to 3 emojis, used by the recipient's sticker search
     * @param string|null $accessibilityLabel Read by screen readers (up to 125 characters)
     * @param string|null $packName Pack name shown when the sticker is opened
     * @param string|null $publisher Publisher shown when the sticker is opened
     * @param string|null $audio URL or base64 of a sound the sticker plays on the recipient's side (max 30 s)
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendSticker(
        string $to,
        ?string $url = null,
        ?string $mediaId = null,
        ?array $emojis = null,
        ?string $accessibilityLabel = null,
        ?string $packName = null,
        ?string $publisher = null,
        ?string $audio = null,
        ?string $replyTo = null,
        ?string $idempotencyKey = null,
    ): array {
        self::mediaSource($url, $mediaId);
        return $this->send('sticker', [
            'to' => $to,
            'url' => $url,
            'mediaId' => $mediaId,
            'emojis' => $emojis,
            'accessibilityLabel' => $accessibilityLabel,
            'packName' => $packName,
            'publisher' => $publisher,
            'audio' => $audio,
            'replyTo' => $replyTo,
        ], $idempotencyKey);
    }

    /**
     * Send a poll.
     *
     * @param list<string> $options At least 2
     * @param bool $multipleAnswers true allows choosing all options (becomes `maxAnswers`)
     * @param int|null $maxAnswers Max answers per person (default 1)
     * @param int|null $endTime When the poll closes (unix seconds, in the future)
     * @param bool|null $hideParticipantName true hides who voted for each option
     * @param bool|null $allowAddOption true lets members add options
     * @param string|null $pollType One of {@see \WiApi\Enum\PollType}; a quiz takes a single answer and requires `$correctAnswer`
     * @param int|null $correctAnswer Index (from 0) of the right option; only with a quiz
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendPoll(
        string $to,
        string $question,
        array $options,
        bool $multipleAnswers = false,
        ?int $maxAnswers = null,
        ?int $endTime = null,
        ?bool $hideParticipantName = null,
        ?bool $allowAddOption = null,
        ?string $pollType = null,
        ?int $correctAnswer = null,
        ?string $idempotencyKey = null,
    ): array {
        return $this->send('poll', [
            'to' => $to,
            'question' => $question,
            'options' => $options,
            'multipleAnswers' => $multipleAnswers,
            'maxAnswers' => $maxAnswers,
            'endTime' => $endTime,
            'hideParticipantName' => $hideParticipantName,
            'allowAddOption' => $allowAddOption,
            'pollType' => $pollType,
            'correctAnswer' => $correctAnswer,
        ], $idempotencyKey);
    }

    /**
     * Send a link with a preview card.
     *
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendLink(
        string $to,
        string $url,
        ?string $title = null,
        ?string $description = null,
        ?string $idempotencyKey = null,
    ): array {
        return $this->send('link', [
            'to' => $to,
            'url' => $url,
            'title' => $title,
            'description' => $description,
        ], $idempotencyKey);
    }

    /**
     * Turn `$text` into speech with the session's voice (or `$voice`) and send it as a voice
     * note. Needs a voice key on the account. `$text` is up to 4000 characters.
     *
     * @param array{provider?: string, voiceId?: string}|null $voice Without it, the session's voice or the account default
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendVoice(
        string $to,
        string $text,
        ?array $voice = null,
        ?string $replyTo = null,
        ?string $idempotencyKey = null,
    ): array {
        return $this->send('voice', [
            'to' => $to,
            'text' => $text,
            'voice' => $voice,
            'replyTo' => $replyTo,
        ], $idempotencyKey);
    }

    /**
     * React to a message with an emoji (`''` removes the reaction).
     *
     * @return array<mixed>
     */
    public function react(string $to, string $messageId, string $emoji): array
    {
        return $this->post('/chat/react', ['to' => $to, 'messageId' => $messageId, 'emoji' => $emoji]);
    }

    /**
     * Replace the text of a message this session sent.
     *
     * @param string $id ID of the message to edit
     * @param list<string>|null $mentions JIDs to mention; omitted: each `@<phone>` in the text becomes a mention
     * @param bool|null $linkPreview false disables the preview card of the first link
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function editMessage(
        string $to,
        string $id,
        string $text,
        ?array $mentions = null,
        ?bool $linkPreview = null,
        ?string $idempotencyKey = null,
    ): array {
        return self::messageResponse($this->chat('/chat/send/edit', [
            'to' => $to,
            'id' => $id,
            'text' => $text,
            'mentions' => $mentions,
            'linkPreview' => $linkPreview,
        ], $idempotencyKey));
    }

    /**
     * Delete a message for everyone. In groups an admin can delete someone else's message:
     * pass `$fromMe = false` and the author as `$participant`.
     *
     * @param string $id ID of the message to delete
     * @param bool|null $fromMe false to delete someone else's message as a group admin (default true)
     * @return array{success: bool}
     */
    public function deleteMessage(string $to, string $id, ?bool $fromMe = null, ?string $participant = null): array
    {
        return $this->chat('/chat/delete', [
            'to' => $to,
            'id' => $id,
            'fromMe' => $fromMe,
            'participant' => $participant,
        ]);
    }

    // ─── Interactive ───────────────────────────────────────────────────────────
    // Unofficial WhatsApp formats: a refusal comes back as `422 interactive_not_delivered`
    // ({@see \WiApi\Exception\WiErrorCode::INTERACTIVE_NOT_DELIVERED}); retrying does not help.

    /**
     * Up to 3 quick-reply buttons.
     *
     * @param list<array{id: string, text: string}> $buttons `id` comes back in the `button_response` message
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendButtons(
        string $to,
        string $body,
        array $buttons,
        ?string $footer = null,
        ?string $replyTo = null,
        ?string $idempotencyKey = null,
    ): array {
        return self::messageResponse($this->chat('/chat/send/buttons', [
            'to' => $to,
            'body' => $body,
            'footer' => $footer,
            'buttons' => $buttons,
            'replyTo' => $replyTo,
        ], $idempotencyKey));
    }

    /**
     * 1 to 3 action buttons (open a link, copy a code, call a number), with an optional
     * image, video or document header.
     *
     * @param list<array{type: 'url', text: string, url: string}|array{type: 'copy', text: string, code: string}|array{type: 'call', text: string, phone: string}> $buttons
     * @param array{image: string}|array{video: string}|array{document: string, filename?: string, mimetype?: string}|null $header
     *        Exactly one of `image`, `video` or `document`
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendCta(
        string $to,
        string $body,
        array $buttons,
        ?string $footer = null,
        ?array $header = null,
        ?string $replyTo = null,
        ?string $idempotencyKey = null,
    ): array {
        return self::messageResponse($this->chat('/chat/send/cta', [
            'to' => $to,
            'body' => $body,
            'footer' => $footer,
            'header' => $header,
            'buttons' => $buttons,
            'replyTo' => $replyTo,
        ], $idempotencyKey));
    }

    /**
     * List of options in sections.
     *
     * @param string $buttonText Text of the button that opens the list
     * @param list<array{title: string, rows: list<array{id: string, title: string, description?: string}>}> $sections
     *        A row `id` comes back in the `list_response` message
     * @return array{messageId: string, id: string, success?: bool, replayed?: bool}
     */
    public function sendList(
        string $to,
        string $title,
        string $body,
        string $buttonText,
        array $sections,
        ?string $footer = null,
        ?string $replyTo = null,
        ?string $idempotencyKey = null,
    ): array {
        return self::messageResponse($this->chat('/chat/send/list', [
            'to' => $to,
            'title' => $title,
            'body' => $body,
            'footer' => $footer,
            'buttonText' => $buttonText,
            'sections' => $sections,
            'replyTo' => $replyTo,
        ], $idempotencyKey));
    }

    // ─── Chat ──────────────────────────────────────────────────────────────────

    /**
     * Mark a chat as read (up to `$lastMessageId`, when given).
     *
     * @return array<mixed>
     */
    public function markRead(string $chatId, ?string $lastMessageId = null): array
    {
        return $this->post('/chat/markread', Field::compact(['chatId' => $chatId, 'lastMessageId' => $lastMessageId]));
    }

    /**
     * Set presence status in a chat: one of {@see \WiApi\Enum\Presence} (`composing`, `recording`, `paused`).
     *
     * @return array<mixed>
     */
    public function presence(string $chatId, string $presence): array
    {
        return $this->post('/chat/presence', ['chatId' => $chatId, 'presence' => $presence]);
    }

    // ─── Contacts ──────────────────────────────────────────────────────────────

    /**
     * Check whether a number has a WhatsApp account and under which JID. Brazilian numbers are
     * checked with and without the 9th digit, like sends.
     *
     * @return array{isOnWhatsApp: bool, jid?: string, phone?: string}
     */
    public function checkNumber(string $phone): array
    {
        return $this->chat('/user/check', ['phone' => $phone]);
    }
}
