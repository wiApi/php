<?php

declare(strict_types=1);

namespace WiApi\Tests;

use PHPUnit\Framework\TestCase;
use WiApi\AccountRestricted;
use WiApi\AccountSecurity;
use WiApi\Connected;
use WiApi\Disconnected;
use WiApi\Exception\WiException;
use WiApi\IncomingMessage;
use WiApi\PollVote;
use WiApi\QrCode;
use WiApi\Receipt;
use WiApi\Webhook;
use WiApi\WebhookEvent;

class EventsTest extends TestCase
{
    private function event(string $name, array $data, array $extra = []): array
    {
        return Webhook::parseEvent(json_encode(['event' => $name, 'session_id' => 's1', 'data' => $data, 'timestamp' => '2026-01-01T00:00:00Z'] + $extra));
    }

    public function testEnvelopeKeepsSessionMetadataAndUnknownEvents(): void
    {
        $e = WebhookEvent::fromArray($this->event('brand.new.event', ['k' => 'v'], [
            'session' => ['id' => 'abc', 'name' => 'Vendas', 'phone' => null],
            'session_metadata' => ['team' => 'sales'],
        ]));

        $this->assertSame('brand.new.event', $e->event);
        $this->assertSame('s1', $e->sessionId);
        $this->assertSame(['id' => 'abc', 'name' => 'Vendas', 'phone' => null], $e->session);
        $this->assertSame(['team' => 'sales'], $e->sessionMetadata);
        $this->assertSame(['k' => 'v'], $e->data);
        $this->assertNull($e->payload());
    }

    public function testEnvelopeWithoutSessionMetadataIsNullNotEmpty(): void
    {
        $e = WebhookEvent::fromArray($this->event('connected', []));
        $this->assertNull($e->sessionMetadata);
        $this->assertNull($e->session);
    }

    public function testMessageExposesSenderAndKeepsUnknownFields(): void
    {
        $m = IncomingMessage::fromEvent($this->event('message', [
            'id' => 'm1', 'chat' => '5511@s.whatsapp.net', 'sender' => '5511@s.whatsapp.net', 'pushName' => 'Ana', 'fromMe' => false,
            'isGroup' => false, 'type' => 'button_response', 'text' => 'Yes', 'timestamp' => 1748790003,
            'button' => ['id' => 'yes', 'text' => 'Yes'], 'list' => ['rowId' => 'r1', 'title' => 'Row'],
            'quoted' => ['id' => 'q1', 'participant' => '9@s.whatsapp.net'], 'mentions' => ['1@s.whatsapp.net'],
            'ptt' => true, 'transcript' => 'olá', 'latitude' => -23.5, 'newField' => 42,
        ]));

        $this->assertSame('5511@s.whatsapp.net', $m->sender);
        $this->assertNull($m->from, 'from is never sent');
        $this->assertSame('button_response', $m->type);
        $this->assertSame(['id' => 'yes', 'text' => 'Yes'], $m->button);
        $this->assertSame(['rowId' => 'r1', 'title' => 'Row'], $m->list);
        $this->assertSame(['id' => 'q1', 'participant' => '9@s.whatsapp.net'], $m->quoted);
        $this->assertSame(['1@s.whatsapp.net'], $m->mentions);
        $this->assertTrue($m->ptt);
        $this->assertSame(-23.5, $m->latitude);
        $this->assertSame(42, $m->raw['newField']);
        $this->assertSame(1748790003, $m->timestamp);
    }

    public function testMessageSentEchoWithEmptySenderAndUnknownTypeStillDecodes(): void
    {
        $m = IncomingMessage::fromEvent($this->event('message.sent', ['id' => 'm', 'chat' => 'c', 'sender' => '', 'fromMe' => true, 'type' => 'carousel', 'timestamp' => 1, 'senderDevice' => 0]));
        $this->assertSame('', $m->sender);
        $this->assertSame('carousel', $m->type);
        $this->assertSame(0, $m->senderDevice);
    }

    public function testTypedPayloadRejectsTheWrongEvent(): void
    {
        $this->expectException(WiException::class);
        Receipt::fromEvent($this->event('message', []));
    }

    public function testReceiptQrAndConnectedPayloads(): void
    {
        $r = Receipt::fromEvent($this->event('receipt', [
            'status' => 'played', 'rawType' => 'played', 'type' => 'played', 'chat' => 'c', 'sender' => 's',
            'messageIds' => ['A', 'B'], 'timestamp' => 5, 'isFromMe' => false, 'messageFromMe' => true, 'messageSender' => 'x',
        ]));
        $this->assertSame('played', $r->status);
        $this->assertSame(['A', 'B'], $r->messageIds);
        $this->assertTrue($r->messageFromMe);

        $qr = QrCode::fromEvent($this->event('qr', [
            'code' => '2@AbC', 'qrImage' => 'data:image/png;base64,xx', 'at' => '2026-01-01T00:00:00Z',
            'session' => ['status' => 'connecting', 'previousStatus' => 'created', 'statusAt' => null, 'statusVersion' => 3, 'account' => ['type' => 'unknown', 'platform' => null]],
        ]));
        $this->assertSame('2@AbC', $qr->code, 'the QR field is `code`');
        $this->assertSame('connecting', $qr->session->status);
        $this->assertSame('created', $qr->session->previousStatus);
        $this->assertNull($qr->session->statusAt);
        $this->assertSame(3, $qr->session->statusVersion);
        $this->assertNull($qr->session->accountPlatform);

        $c = Connected::fromEvent($this->event('connected', ['phone' => '5511', 'pushName' => 'Ana', 'platform' => 'smba', 'accountType' => 'business', 'phoneChanged' => true, 'previousPhone' => '5522']));
        $this->assertSame('business', $c->accountType);
        $this->assertTrue($c->phoneChanged);
        $this->assertSame('5522', $c->previousPhone);
    }

    public function testDisconnectedKeepsTheTimeAndSessionState(): void
    {
        $d = Disconnected::fromEvent($this->event('disconnected', [
            'reason' => 'temporary_ban', 'willReconnect' => true, 'retryAfterSeconds' => 60, 'at' => '2026-01-01T00:00:00Z',
            'session' => ['status' => 'disconnected', 'previousStatus' => 'connected', 'statusAt' => '2026-01-01T00:00:00Z', 'statusVersion' => 9, 'account' => ['type' => 'personal', 'platform' => 'android']],
        ]));
        $this->assertSame('2026-01-01T00:00:00Z', $d->at);
        $this->assertSame(9, $d->session->statusVersion);
        $this->assertSame('android', $d->session->accountPlatform);
    }

    public function testPollVoteAccountSecurityAndRestricted(): void
    {
        $v = PollVote::fromEvent($this->event('poll.vote', [
            'chat' => 'c', 'sender' => 's', 'pollId' => 'p', 'messageId' => 'm', 'fromMe' => false, 'timestamp' => 7,
            'selectedOptionHashes' => ['ab', 'cd'], 'votes' => ['A'],
        ]));
        $this->assertSame(['ab', 'cd'], $v->selectedOptionHashes);
        $this->assertSame(['A'], $v->votes);
        $this->assertNull($v->error);

        $s = AccountSecurity::fromEvent($this->event('account.security', ['kind' => 'device_linked', 'origin' => 'other_device', 'at' => 'x', 'detail' => ['device' => 2]]));
        $this->assertSame('device_linked', $s->kind);
        $this->assertSame(['device' => 2], $s->detail);

        $r = AccountRestricted::fromEvent($this->event('account.restricted', ['is_active' => true, 'enforcement_type' => 'x', 'ends_at' => 1900000000]));
        $this->assertTrue($r->isActive);
        $this->assertSame(1900000000, $r->endsAt);
        $this->assertSame('x', $r->enforcementType);
    }
}
