<?php

declare(strict_types=1);

namespace WiApi\Tests;

use PHPUnit\Framework\TestCase;
use WiApi\Exception\WiException;
use WiApi\Http\Response;
use WiApi\Tests\Support\RecordingTransport;
use WiApi\Wi;

class TransportTest extends TestCase
{
    private function wi(RecordingTransport $t, int $timeout = 30): Wi
    {
        return new Wi('key-1', 'https://test.wi.api.br/', $timeout, $t);
    }

    public function testSendsApiKeyAndJsonBodyToTheBaseUrl(): void
    {
        $t = new RecordingTransport(RecordingTransport::json(['messageId' => 'm1']));
        $this->wi($t)->session('s1')->sendText('55', 'hi');

        $r = $t->last();
        $this->assertSame('POST', $r->method);
        $this->assertSame('https://test.wi.api.br/sessions/s1/messages/send-text', $r->url);
        $this->assertSame('key-1', $r->header('X-API-Key'));
        $this->assertSame('application/json', $r->header('content-type'));
        $this->assertSame(['to' => '55', 'text' => 'hi'], $t->lastBody());
    }

    public function testSessionIdIsOnePercentEncodedPathSegment(): void
    {
        $t = new RecordingTransport();
        $this->wi($t)->session('Vendas – SP/2 ?x 🚀')->status();

        $this->assertSame(
            'https://test.wi.api.br/sessions/Vendas%20%E2%80%93%20SP%2F2%20%3Fx%20%F0%9F%9A%80/status',
            $t->last()->url,
        );
    }

    public function testRoutesOutsideSessionsNameTheSessionInTheQueryNotAHeader(): void
    {
        $t = new RecordingTransport(RecordingTransport::json(['isOnWhatsApp' => true]));
        $this->wi($t)->session('Vendas – SP')->checkNumber('5511999999999');

        $r = $t->last();
        $this->assertSame('https://test.wi.api.br/user/check?session_id=Vendas%20%E2%80%93%20SP', $r->url);
        $this->assertNull($r->header('x-instance'));
        $this->assertSame(['phone' => '5511999999999'], $t->lastBody());
    }

    public function testIdempotencyKeyHeaderOnSendsOnly(): void
    {
        $t = new RecordingTransport();
        $session = $this->wi($t)->session('s');
        $session->sendText('55', 'hi', idempotencyKey: 'key-abc');
        $this->assertSame('key-abc', $t->last()->header('Idempotency-Key'));

        $session->sendText('55', 'hi');
        $this->assertNull($t->last()->header('Idempotency-Key'));

        $session->editMessage('55', 'id1', 'x', idempotencyKey: 'edit-1');
        $this->assertSame('edit-1', $t->last()->header('Idempotency-Key'));
    }

    public function testEmptySuccessBodyIsNotAnError(): void
    {
        $t = new RecordingTransport(new Response(204, ''));
        $this->assertSame([], $this->wi($t)->session('s')->logout());
    }

    public function testLongPollRaisesTheTimeoutToWaitPlusTenSeconds(): void
    {
        $t = new RecordingTransport(RecordingTransport::json(['status' => 'connected', 'changed' => false]));
        $session = $this->wi($t, 30)->session('s');

        $session->status(wait: 50, since: 7);
        $this->assertSame('https://test.wi.api.br/sessions/s/status?wait=50&since=7', $t->last()->url);
        $this->assertSame(60, (int) $t->last()->timeout);

        $session->status(wait: 5, since: 1);
        $this->assertSame(30, (int) $t->last()->timeout, 'a short wait never lowers the client timeout');

        $session->status();
        $this->assertSame('https://test.wi.api.br/sessions/s/status', $t->last()->url);
        $this->assertSame(30, (int) $t->last()->timeout);
    }

    public function testNon2xxBecomesAWiExceptionWithRetryAfterFromTheHeader(): void
    {
        $t = new RecordingTransport(new Response(
            429,
            '{"error":{"code":"rate_limited","message":"slow down","limit":10}}',
            ['Retry-After' => '7'],
        ));

        try {
            $this->wi($t)->session('s')->sendText('55', 'hi');
            $this->fail('expected WiException');
        } catch (WiException $e) {
            $this->assertSame(429, $e->statusCode);
            $this->assertSame('rate_limited', $e->errorCode);
            $this->assertSame('slow down', $e->getMessage());
            $this->assertSame(7, $e->retryAfterSeconds);
            $this->assertSame(['limit' => 10], $e->details);
            $this->assertTrue($e->isRateLimited());
        }
    }

    public function testNetworkErrorsPropagateFromTheTransport(): void
    {
        $t = new RecordingTransport(new WiException('cURL error: timeout'));
        $this->expectException(WiException::class);
        $this->wi($t)->session('s')->status();
    }

    public function testInvalidJsonInASuccessfulAnswerIsAWiException(): void
    {
        $t = new RecordingTransport(new Response(200, '<html>'));
        $this->expectException(WiException::class);
        $this->wi($t)->session('s')->status();
    }
}
