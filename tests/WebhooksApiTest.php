<?php

declare(strict_types=1);

namespace WiApi\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use WiApi\Enum\WebhookEventType;
use WiApi\Tests\Support\RecordingTransport;
use WiApi\Wi;

class WebhooksApiTest extends TestCase
{
    private const BASE = 'https://test.wi.api.br';

    private function session(RecordingTransport $t): \WiApi\Session
    {
        return (new Wi('key', self::BASE, 30, $t))->session('Vendas – SP');
    }

    private function hook(array $extra = []): array
    {
        return $extra + [
            'id' => 'wh_1', 'sessionId' => 'sess-uuid', 'url' => 'https://app.example/hook', 'hasSecret' => true,
            'secretFingerprint' => 'abcd1234', 'events' => ['message'], 'retryCount' => 3, 'active' => true,
            'status' => 'active', 'consecutiveFailures' => 0, 'createdAt' => '2026-01-01T00:00:00Z',
        ];
    }

    public function testListSendsSessionIdAndReadsTheNextCursor(): void
    {
        $t = new RecordingTransport(RecordingTransport::json([$this->hook(), $this->hook(['id' => 'wh_2'])], 200, ['X-Next-Cursor' => 'cur-2']));
        $page = $this->session($t)->webhooks->list(mine: true, limit: 2, cursor: 'cur-1');

        $this->assertSame('GET', $t->last()->method);
        $this->assertSame(self::BASE . '/webhooks?sessionId=Vendas%20%E2%80%93%20SP&mine=true&limit=2&cursor=cur-1', $t->last()->url);
        $this->assertSame('cur-2', $page->nextCursor);
        $this->assertSame(['wh_1', 'wh_2'], array_map(fn ($w) => $w->id, $page->webhooks));
        $this->assertTrue($page->webhooks[0]->hasSecret);
        $this->assertNull($page->webhooks[0]->secret);
        $this->assertSame('abcd1234', $page->webhooks[0]->secretFingerprint);
    }

    public function testLastPageHasNoCursorAndMineIsOmittedWhenFalse(): void
    {
        $t = new RecordingTransport(RecordingTransport::json([]));
        $page = $this->session($t)->webhooks->list(mine: false);

        $this->assertNull($page->nextCursor);
        $this->assertSame([], $page->webhooks);
        $this->assertSame(self::BASE . '/webhooks?sessionId=Vendas%20%E2%80%93%20SP', $t->last()->url);
    }

    public function testCreateGeneratesA64HexSecretWhenOmitted(): void
    {
        $t = new RecordingTransport(RecordingTransport::json($this->hook()));
        $hooks = $this->session($t)->webhooks;

        $hooks->create('https://app.example/hook', events: [WebhookEventType::MESSAGE, WebhookEventType::RECEIPT], retryCount: 5, label: 'prod', legacySignatures: false);
        $first = $t->lastBody();
        $hooks->create('https://app.example/hook');
        $second = $t->lastBody();

        $this->assertSame('POST', $t->last()->method);
        $this->assertSame(self::BASE . '/webhooks', $t->last()->url);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $first['secret']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $second['secret']);
        $this->assertNotSame($first['secret'], $second['secret']);
        unset($first['secret'], $second['secret']);
        $this->assertSame([
            'sessionId' => 'Vendas – SP', 'url' => 'https://app.example/hook', 'events' => ['message', 'receipt'],
            'retryCount' => 5, 'label' => 'prod', 'legacySignatures' => false,
        ], $first);
        $this->assertSame(['sessionId' => 'Vendas – SP', 'url' => 'https://app.example/hook'], $second);
    }

    public function testCreateKeepsAGivenSecretAndReturnsTheOneFromTheServer(): void
    {
        $t = new RecordingTransport(RecordingTransport::json($this->hook(['secret' => 'my-secret'])));
        $created = $this->session($t)->webhooks->create('https://app.example/hook', secret: 'my-secret', headers: ['X-Env' => 'prod']);

        $this->assertSame('my-secret', $t->lastBody()['secret']);
        $this->assertSame(['X-Env' => 'prod'], $t->lastBody()['headers']);
        $this->assertSame('my-secret', $created->secret);
    }

    public function testUpdatePatchesOnlyTheGivenKeysAndNullClearsTheLabel(): void
    {
        $t = new RecordingTransport(RecordingTransport::json($this->hook(['active' => false])));
        $hooks = $this->session($t)->webhooks;

        $r = $hooks->update('wh/1', ['active' => false, 'label' => null, 'retryCount' => 0]);

        $this->assertSame('PATCH', $t->last()->method);
        $this->assertSame(self::BASE . '/webhooks/wh%2F1', $t->last()->url);
        $this->assertSame('{"active":false,"label":null,"retryCount":0}', $t->last()->body);
        $this->assertFalse($r->active);

        $this->expectException(InvalidArgumentException::class);
        $hooks->update('wh_1', ['sessionId' => 'other']);
    }

    public function testDeleteDeliveriesAndReplay(): void
    {
        $t = new RecordingTransport([
            RecordingTransport::json(['deleted' => true, 'id' => 'wh_1']),
            RecordingTransport::json([['id' => 'd1', 'event' => 'message', 'status' => 'failed', 'statusCode' => 500, 'attempts' => 3, 'error' => 'boom', 'createdAt' => '2026-01-01T00:00:00Z']]),
            RecordingTransport::json(['id' => 'd1', 'replayed' => true, 'statusCode' => 200]),
        ]);
        $hooks = $this->session($t)->webhooks;

        $this->assertTrue($hooks->delete('wh_1')['deleted']);
        $this->assertSame('DELETE', $t->last()->method);
        $this->assertSame(self::BASE . '/webhooks/wh_1', $t->last()->url);

        $deliveries = $hooks->deliveries('wh_1', new \DateTimeImmutable('2026-01-01T03:00:00+03:00'), 'message');
        $this->assertSame(self::BASE . '/webhooks/wh_1/deliveries?since=2026-01-01T00%3A00%3A00.000Z&event=message', $t->last()->url);
        $this->assertSame('failed', $deliveries[0]->status);
        $this->assertSame(500, $deliveries[0]->statusCode);
        $this->assertSame(3, $deliveries[0]->attempts);

        $r = $hooks->replay('wh_1', 'd/1');
        $this->assertSame('POST', $t->last()->method);
        $this->assertSame(self::BASE . '/webhooks/wh_1/deliveries/d%2F1/replay', $t->last()->url);
        $this->assertTrue($r['replayed']);
    }

    public function testDeliveriesAcceptsAnRfc3339String(): void
    {
        $t = new RecordingTransport(RecordingTransport::json([]));
        $this->session($t)->webhooks->deliveries('wh_1', '2026-01-01T00:00:00Z');
        $this->assertSame(self::BASE . '/webhooks/wh_1/deliveries?since=2026-01-01T00%3A00%3A00Z', $t->last()->url);
    }

    public function testEventCatalogHas64NamesAndNoLegacyAliases(): void
    {
        $this->assertCount(64, WebhookEventType::ALL);
        $this->assertCount(64, array_unique(WebhookEventType::ALL));
        $this->assertContains('call.agent_result', WebhookEventType::ALL);
        $this->assertNotContains('messages', WebhookEventType::ALL);
        $this->assertNotContains('connection', WebhookEventType::ALL);
        $this->assertNotContains(WebhookEventType::MESSAGE_DELETED, WebhookEventType::ALL);
        $this->assertTrue(WebhookEventType::isKnown('pairing.failed'));
        $this->assertFalse(WebhookEventType::isKnown('message.deleted'));
    }
}
