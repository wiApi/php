# wi-api PHP SDK

[![Packagist Version](https://img.shields.io/packagist/v/wi-api/php?style=flat-square)](https://packagist.org/packages/wi-api/php)
[![license](https://img.shields.io/badge/license-MIT-informational?style=flat-square)](LICENSE)
[![PHP](https://img.shields.io/badge/php-%3E%3D8.1-informational?style=flat-square)](https://www.php.net/)

PHP SDK for [wi-api](https://wi.api.br). Send and receive WhatsApp messages with no external dependencies.

Requires PHP 8.1+, `ext-curl`, and `ext-json`.

## Install

```bash
composer require wi-api/php
```

## Quick start

```php
use WiApi\Wi;

$wi = new Wi(apiKey: $_ENV['WI_API_KEY']);
$msg = $wi->session('my-instance')->sendText(
    to:   '5511999999999',
    text: 'Hello from wi-api',
);
echo $msg['messageId'];
```

## Sessions

```php
$session = $wi->session('my-instance');

$session->connect();

$qr = $session->qr();
echo $qr['qrImage']; // PNG data URI; $qr['qr'] is the pairing string

$pair = $session->pairPhone('5511999999999');
echo $pair['pairCode']; // 8-character code

$status = $session->status();
echo $status['connected'] ? 'connected' : 'disconnected';
// also: paused, canSend, statusVersion, account['type'], lastPairing, lastDisconnect

$session->pause();      // durable pause: no automatic reconnection
$session->resume();
$session->disconnect(); // keeps session keys
$session->logout();     // removes session keys
```

`status()` is also a long poll: pass the `statusVersion` you know and it answers as soon as something changes
(or after `wait` seconds, with `changed: false`). The request timeout is raised to cover the wait.

```php
$version = $session->status()['statusVersion'];

while (true) {
    $status = $session->status(wait: 30, since: $version); // wait: 1 to 50 seconds
    $version = $status['statusVersion'];
    if ($status['changed']) {
        // react to $status['status']
    }
}
```

A session name may hold spaces, `/`, `–` or emoji: the SDK sends it as one percent-encoded path segment, and as the
`session_id` query parameter on the routes outside `/sessions/{id}` (never in a header, which cannot carry them).

## Sending messages

```php
// Text
$session->sendText(to: '5511999999999', text: 'Hello!');

// Reply, mentions, no link preview
$session->sendText(to: '5511999999999', text: 'Got it', replyTo: $messageId);
$session->sendText(to: '120363000000000000@g.us', text: 'Hi @5511988887777', mentions: ['5511988887777@s.whatsapp.net']);
$session->sendText(to: '5511999999999', text: 'https://wi.api.br', linkPreview: false);

// Image
$session->sendImage(
    to:      '5511999999999',
    url:     'https://example.com/photo.jpg',
    caption: 'Look at this',
);

// Voice note
$session->sendAudio(to: '5511999999999', url: 'https://example.com/audio.ogg', ptt: true);

// Document
$session->sendDocument(
    to:       '5511999999999',
    url:      'https://example.com/report.pdf',
    filename: 'report.pdf',
);

// Location
$session->sendLocation(
    to:        '5511999999999',
    latitude:  -23.5505,
    longitude: -46.6333,
    title:     'São Paulo',
);

// Poll
$session->sendPoll(
    to:       '5511999999999',
    question: 'Best stack?',
    options:  ['PHP', 'Go', 'Rust', 'Node.js'],
);

// Reaction
$session->react(to: '5511999999999', messageId: $messageId, emoji: '👍');

// Link, voice (text to speech), edit, delete, check a number
$session->sendLink(to: '5511999999999', url: 'https://wi.api.br', title: 'wi');
$session->sendVoice(to: '5511999999999', text: 'Olá! Seu pedido saiu para entrega.');
$session->editMessage(to: '5511999999999', id: $messageId, text: 'Fixed text');
$session->deleteMessage(to: '5511999999999', id: $messageId);
$session->checkNumber('5511999999999'); // ['isOnWhatsApp' => true, 'jid' => ...]
```

Every send returns `messageId` and `id` (same value). `quoted` still works but is deprecated: it is sent as `replyTo`.

### Idempotency

Pass `idempotencyKey` to a send so retrying one that timed out cannot send twice. The same key and body within 24 hours
returns the first answer with `replayed: true`; the same key with another body fails with `idempotency_conflict`.

```php
$session->sendText(to: '5511999999999', text: 'Order #42 shipped', idempotencyKey: 'order-42-shipped');
```

### Interactive messages

Unofficial WhatsApp formats: WhatsApp may refuse one with `422 interactive_not_delivered`, and retrying does not help.

```php
$session->sendButtons(
    to: '5511999999999',
    body: 'Confirm your order?',
    buttons: [['id' => 'yes', 'text' => 'Yes'], ['id' => 'no', 'text' => 'No']], // up to 3
);

$session->sendCta(
    to: '5511999999999',
    body: 'Pay with Pix',
    buttons: [
        ['type' => 'copy', 'text' => 'Copy code', 'code' => '00020126...'],
        ['type' => 'url', 'text' => 'Open invoice', 'url' => 'https://example.com/i/42'],
    ],
    header: ['image' => 'https://example.com/banner.png'], // exactly one of image, video, document
);

$session->sendList(
    to: '5511999999999',
    title: 'Menu',
    body: 'Pick one',
    buttonText: 'Open',
    sections: [['title' => 'Mains', 'rows' => [['id' => 'r1', 'title' => 'Pasta', 'description' => 'R$ 32']]]],
);
```

The tapped button or row arrives as a `message` with `type` `button_response` / `list_response`.

## Media

Upload a file once and send it by `mediaId` instead of a public URL. `upload()` reserves the upload, sends the bytes to
the signed URL (without your API key) and confirms it; a failed upload throws and nothing is confirmed.

```php
$media = $wi->media->upload(file_get_contents('report.pdf'), 'report.pdf', 'application/pdf');

$session->sendDocument(to: '5511999999999', mediaId: $media->mediaId, filename: 'report.pdf');
$session->groups->setPhoto('120363000000000000@g.us', mediaId: $media->mediaId);
```

`sendImage`, `sendVideo`, `sendAudio`, `sendDocument` and `sendSticker` take `url` or `mediaId`, never both. For the
two steps by hand: `$wi->media->createUpload(...)` and `$wi->media->complete($mediaId)`.

## Groups

```php
use WiApi\Enum\GroupEphemeral;
use WiApi\Enum\JoinRequestAction;

$groups = $session->groups;

$page = $groups->list(query: 'team', limit: 20, offset: 0); // $page->groups, $page->total (X-Total-Count)
$created = $groups->create('Team', ['5511999999999', '5511988887777'], description: 'Sales');
$jid = $created->group->jid;

$result = $groups->addParticipants($jid, ['5511977776666']); // also remove / promote / demote
foreach ($result->participants as $p) {
    if (!$p->success) { /* $p->status: 403 privacy, 404 not on WhatsApp, 409 already a member */ }
}

$info = $groups->info($jid);               // $info->group->participants is the member count
$groups->participantsDetailed($jid);       // role: participant | admin | superadmin
$groups->inviteLink($jid);                 // ['link' => ...]; revokeInviteLink() issues a new one
$groups->inviteInfo('INVITECODE');         // or ['link' => ...]; join() takes the same
$groups->setName($jid, 'Team 2026');
$groups->setTopic($jid, 'Description');
$groups->setAnnounce($jid, true);          // only admins send
$groups->setLocked($jid, true);            // only admins edit info
$groups->setEphemeral($jid, GroupEphemeral::DAYS_7);
$groups->setJoinApproval($jid, true);
$groups->updateJoinRequests($jid, ['5511977776666@s.whatsapp.net'], JoinRequestAction::APPROVE);
```

`list()` returns `X-Total-Count` as `total` only when you send `query`, `fields`, `limit` or `offset`; otherwise it is `null`.

## Webhook management

Register where the session's events are delivered. Without `secret` the SDK generates one (32 random bytes as 64 hex
characters), so every delivery is signed. It is only returned by `create()`: store it.

```php
use WiApi\Enum\WebhookEventType;

$hook = $session->webhooks->create(
    url: 'https://app.example.com/wi/webhook',
    events: [WebhookEventType::MESSAGE, WebhookEventType::RECEIPT, WebhookEventType::DISCONNECTED],
    legacySignatures: false, // only x-wi-signature-v2
);
saveSecret($hook->id, $hook->secret);

$page = $session->webhooks->list(limit: 50);         // $page->nextCursor, null on the last page
$session->webhooks->update($hook->id, ['active' => false, 'label' => null]);
foreach ($session->webhooks->deliveries($hook->id, since: new DateTimeImmutable('-1 day')) as $d) {
    if ($d->status === 'failed') {
        $session->webhooks->replay($hook->id, $d->id);
    }
}
$session->webhooks->delete($hook->id);
```

`events` takes the names of the catalog (`WebhookEventType::ALL`, 64 names); `messages` and `connection` are not event
names and fail with `400 invalid_events`.

## Receiving webhooks

Every delivery is signed with `x-wi-signature-v2: t=<unix seconds>,v1=<hex>`, the HMAC-SHA256 of `"<t>.<raw body>"`.
Verification checks the timestamp (5 minutes by default, so a captured request cannot be replayed) and compares in
constant time. Always verify the **raw body exactly as received** (`file_get_contents('php://input')`), never JSON you
decoded and encoded again.

A delivery with only the legacy `x-wi-signature` (body only, no timestamp) is **rejected**: anyone could strip the v2
header and replay it. Pass `allowLegacySignature: true` only if you must accept an old server.

```php
use WiApi\Webhook;
use WiApi\Exception\WiException;

$body = file_get_contents('php://input');

try {
    $event = Webhook::verifyDelivery(
        rawBody: $body,
        headers: getallheaders(),
        secret:  $_ENV['WI_WEBHOOK_SECRET'],
    );

    match ($event['event']) {
        'message'   => handleMessage($event['data']),
        'connected' => handleConnected($event['data']),
        default     => null,
    };

    http_response_code(204);
} catch (WiException $e) {
    http_response_code($e->statusCode ?: 400);
}
```

`Webhook::verifyWebhook($body, $headers, $secret)` does the same check and returns a boolean (an empty secret never
verifies).

### Typed handler

`WebhookHandler` verifies, decodes and routes by event. Each handler gets the typed payload and the envelope
(`$event->sessionId`, `$event->session`, `$event->sessionMetadata`, `$event->data`); `onEvent` is a catch-all that runs
first for every event. `handle()` returns the status to answer with: `204`, `401` (bad signature), `400` (bad body) or
`500` (a handler threw: the server retries).

```php
use WiApi\Disconnected;
use WiApi\IncomingMessage;
use WiApi\WebhookHandler;

$handler = new WebhookHandler(
    secret: $_ENV['WI_WEBHOOK_SECRET'],
    onMessage: function (IncomingMessage $m) {
        // $m->sender is who wrote it (there is no `from`); $m->chat is where; $m->type is text, image, ...
        if ($m->type === 'text') {
            reply($m->chat, $m->text);
        }
    },
    onDisconnected: fn (Disconnected $d) => $d->willReconnect || alertOwner($d->reason),
);

http_response_code($handler->handle(file_get_contents('php://input'), getallheaders()));
```

Handlers exist for `message`, `message.sent`, `receipt`, `connecting`, `connected`, `disconnected`, `qr` (`$qr->code`),
`pairing.failed`, `pairing.succeeded`, `poll.vote`, `account.security` and `account.restricted`; any other event reaches
`onEvent` only, with its raw `data`. Event names are in `WebhookEventType`; a name a newer server adds still decodes.

`disconnected` carries `willReconnect` on every delivery, so you never need to know each `reason`:

```php
use WiApi\Disconnected;

if ($event['event'] === 'disconnected') {
    $d = Disconnected::fromEvent($event);
    if (!$d->willReconnect) {
        // offline until you act: $d->resume is "connect" or "resume"
        alertOwner($event['session_id'], $d->reason);
    }
    // an unknown reason ($d->isKnownReason() === false) follows willReconnect too
}
```

`pairing.failed` says how a pairing attempt ended without linking the number (`method` is `qr` or `code`):

```php
use WiApi\PairingFailed;
use WiApi\PairingFailureReason;

if ($event['event'] === 'pairing.failed') {
    $p = PairingFailed::fromEvent($event);
    if ($p->reason === PairingFailureReason::TIMEOUT) {
        // nobody read the QR or typed the code in time: call connect again
    }
    // an unknown reason ($p->isKnownReason() === false) is handled like "error"
}
```

Laravel:

```php
Route::post('/webhook', function (Request $request) {
    try {
        $event = Webhook::verifyDelivery(
            rawBody: $request->getContent(),
            headers: $request->headers->all(),
            secret:  config('services.wiapi.webhook_secret'),
        );
    } catch (WiException) {
        abort(401);
    }

    match ($event['event']) {
        'message' => MessageReceived::dispatch($event['data']),
        default   => null,
    };

    return response()->noContent();
});
```

## Error handling

Every failure is a `WiException`: a non-2xx answer, a network error or an invalid webhook.

```php
use WiApi\Exception\WiErrorCode;
use WiApi\Exception\WiException;

try {
    $msg = $session->sendText(to: '5511999999999', text: 'Hello');
} catch (WiException $e) {
    $e->statusCode;         // HTTP status (0 when no answer arrived)
    $e->errorCode;          // stable code: branch on this, never on the message
    $e->getMessage();
    $e->retryAfterSeconds;  // body retryAfterSeconds, else the Retry-After header; null when absent
    $e->details;            // other fields of the error object (requiredScope, reason, ...)

    if ($e->isRateLimited()) {          // 429
        sleep($e->retryAfterSeconds ?? 1);
    } elseif ($e->errorCode === WiErrorCode::INTERACTIVE_NOT_DELIVERED) {
        // WhatsApp refused it; retrying does not help
    }
}
```

`WiErrorCode` lists the documented codes (https://docs.wi.api.br/api/errors/); the set is open, keep a default branch.

## Configuration

```php
$wi = new Wi(
    apiKey:  $_ENV['WI_API_KEY'],
    baseUrl: 'https://endpoint.wi.api.br', // default
    timeout: 30,                            // seconds
);
```

Requests go through a `WiApi\Http\Transport` (curl by default, redirects never followed). Pass your own as
`transport:` to route requests elsewhere or to capture them in tests without network:

```php
final class FakeTransport implements \WiApi\Http\Transport
{
    public array $requests = [];

    public function send(\WiApi\Http\Request $request): \WiApi\Http\Response
    {
        $this->requests[] = $request; // ->method, ->url, ->headers, ->body
        return new \WiApi\Http\Response(200, '{"messageId":"m1"}');
    }
}

$wi = new Wi(apiKey: 'test', transport: $fake = new FakeTransport());
```

## Resources

- [Packagist](https://packagist.org/packages/wi-api/php)
- [Dashboard](https://wi.api.br)
- [Docs](https://docs.wi.api.br)
- [Changelog](https://github.com/wiApi/php/releases)
