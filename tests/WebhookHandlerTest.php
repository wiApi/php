<?php

declare(strict_types=1);

namespace WiApi\Tests;

use PHPUnit\Framework\TestCase;
use WiApi\AccountRestricted;
use WiApi\AccountSecurity;
use WiApi\Connected;
use WiApi\Connecting;
use WiApi\Disconnected;
use WiApi\IncomingMessage;
use WiApi\PairingFailed;
use WiApi\PairingSucceeded;
use WiApi\PollVote;
use WiApi\QrCode;
use WiApi\Receipt;
use WiApi\WebhookEvent;
use WiApi\WebhookHandler;

class WebhookHandlerTest extends TestCase
{
    private const SECRET = 's3cret';
    private const NOW = 1_800_000_000;

    /** @return array<string, string> */
    private function signed(string $body): array
    {
        return ['X-WI-Signature-V2' => 't=' . self::NOW . ',v1=' . hash_hmac('sha256', self::NOW . '.' . $body, self::SECRET)];
    }

    private function body(string $event, array $data): string
    {
        return json_encode(['event' => $event, 'session_id' => 's1', 'data' => $data, 'timestamp' => '2026-01-01T00:00:00Z']);
    }

    public function testRoutesEachEventToItsHandlerWithTheTypedPayload(): void
    {
        $cases = [
            ['message', ['id' => 'm', 'chat' => 'c', 'sender' => 's', 'fromMe' => false, 'type' => 'text', 'text' => 'hi', 'timestamp' => 1], 'onMessage', IncomingMessage::class],
            ['message.sent', ['id' => 'm', 'chat' => 'c', 'sender' => '', 'fromMe' => true, 'type' => 'text', 'timestamp' => 1], 'onMessageSent', IncomingMessage::class],
            ['receipt', ['status' => 'read', 'rawType' => 'read', 'type' => 'read', 'chat' => 'c', 'sender' => 's', 'messageIds' => ['m'], 'timestamp' => 1, 'isFromMe' => false, 'messageFromMe' => true], 'onReceipt', Receipt::class],
            ['connecting', ['at' => 'x'], 'onConnecting', Connecting::class],
            ['connected', ['phone' => '55'], 'onConnected', Connected::class],
            ['disconnected', ['reason' => 'transient', 'willReconnect' => true], 'onDisconnected', Disconnected::class],
            ['qr', ['code' => '2@abc'], 'onQr', QrCode::class],
            ['pairing.failed', ['method' => 'qr', 'reason' => 'timeout', 'at' => 'x'], 'onPairingFailed', PairingFailed::class],
            ['pairing.succeeded', ['method' => 'code', 'at' => 'x'], 'onPairingSucceeded', PairingSucceeded::class],
            ['poll.vote', ['chat' => 'c', 'sender' => 's', 'pollId' => 'p', 'messageId' => 'm', 'fromMe' => false, 'timestamp' => 1, 'selectedOptionHashes' => ['ab']], 'onPollVote', PollVote::class],
            ['account.security', ['kind' => 'device_linked', 'origin' => 'other_device', 'at' => 'x'], 'onAccountSecurity', AccountSecurity::class],
            ['account.restricted', ['is_active' => true], 'onAccountRestricted', AccountRestricted::class],
        ];

        foreach ($cases as [$event, $data, $option, $class]) {
            $calls = [];
            $other = [];
            $handler = new WebhookHandler(...[
                'secret' => self::SECRET,
                'onEvent' => function (WebhookEvent $e) use (&$other) { $other[] = $e->event; },
                $option => function (object $payload, WebhookEvent $e) use (&$calls) { $calls[] = [$payload, $e]; },
            ]);

            $body = $this->body($event, $data);
            $this->assertSame(204, $handler->handle($body, $this->signed($body), self::NOW), $event);
            $this->assertCount(1, $calls, $event);
            $this->assertInstanceOf($class, $calls[0][0], $event);
            $this->assertSame($event, $calls[0][1]->event);
            $this->assertSame('s1', $calls[0][1]->sessionId);
            $this->assertSame([$event], $other, 'the catch-all sees every event');
        }
    }

    public function testAnEventWithoutHandlerOrTypedClassIsStillAcknowledged(): void
    {
        $seen = [];
        $handler = new WebhookHandler(secret: self::SECRET, onEvent: function (WebhookEvent $e) use (&$seen) { $seen[] = $e; });
        $body = $this->body('group.update', ['x' => 1]);

        $this->assertSame(204, $handler->handle($body, $this->signed($body), self::NOW));
        $this->assertSame(['x' => 1], $seen[0]->data);
        $this->assertNull($seen[0]->payload());
    }

    public function testRejectsBadSignatureWithoutCallingAnyHandler(): void
    {
        $called = false;
        $handler = new WebhookHandler(secret: self::SECRET, onEvent: function () use (&$called) { $called = true; });
        $body = $this->body('message', ['id' => 'm']);

        $this->assertSame(401, $handler->handle($body, ['x-wi-signature-v2' => 't=' . self::NOW . ',v1=' . str_repeat('0', 64)], self::NOW));
        $this->assertSame(401, $handler->handle($body, $this->signed($body), self::NOW + 301), 'stale');
        $this->assertSame(401, $handler->handle($body . ' ', $this->signed($body), self::NOW), 'tampered');
        $this->assertFalse($called);
    }

    public function testLegacyOnlyDeliveryNeedsTheExplicitOption(): void
    {
        $body = $this->body('connected', []);
        $headers = ['x-wi-signature' => 'sha256=' . hash_hmac('sha256', $body, self::SECRET)];

        $this->assertSame(401, (new WebhookHandler(self::SECRET))->handle($body, $headers, self::NOW));
        $this->assertSame(204, (new WebhookHandler(self::SECRET, allowLegacySignature: true))->handle($body, $headers, self::NOW));
    }

    public function testToleranceIsConfigurable(): void
    {
        $body = $this->body('connected', []);
        $handler = new WebhookHandler(self::SECRET, toleranceSeconds: 600);
        $this->assertSame(204, $handler->handle($body, $this->signed($body), self::NOW + 500));
    }

    public function testInvalidJsonIs400AndAThrowingHandlerIs500(): void
    {
        $handler = new WebhookHandler(self::SECRET);
        $this->assertSame(400, $handler->handle('not json', $this->signed('not json'), self::NOW));
        $this->assertSame(400, $handler->handle('{"data":{}}', $this->signed('{"data":{}}'), self::NOW), 'no event name');

        $errors = ini_set('error_log', '/dev/null');
        try {
            $handler = new WebhookHandler(self::SECRET, onConnected: function () { throw new \RuntimeException('db down'); });
            $body = $this->body('connected', []);
            $this->assertSame(500, $handler->handle($body, $this->signed($body), self::NOW));
        } finally {
            ini_set('error_log', (string) $errors);
        }
    }

    public function testAnUnreadablePayloadOfAKnownEventIs400(): void
    {
        $handler = new WebhookHandler(self::SECRET, onDisconnected: fn () => null);
        $body = $this->body('disconnected', ['reason' => 'transient']);
        $this->assertSame(400, $handler->handle($body, $this->signed($body), self::NOW));
    }
}
