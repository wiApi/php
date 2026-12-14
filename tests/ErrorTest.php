<?php

declare(strict_types=1);

namespace WiApi\Tests;

use PHPUnit\Framework\TestCase;
use WiApi\Exception\WiErrorCode;
use WiApi\Exception\WiException;

class ErrorTest extends TestCase
{
    public function testNestedShapeKeepsTheExtraFieldsAsDetails(): void
    {
        $e = WiException::fromResponse(403, json_encode(['error' => [
            'code' => 'key_forbidden',
            'message' => 'read-only key',
            'requiredScope' => 'messages:send',
        ]]));

        $this->assertSame(WiErrorCode::KEY_FORBIDDEN, $e->errorCode);
        $this->assertSame('read-only key', $e->getMessage());
        $this->assertSame(['requiredScope' => 'messages:send'], $e->details);
        $this->assertNull($e->retryAfterSeconds);
        $this->assertFalse($e->isRateLimited());
    }

    public function testFlatLegacyShapeStillReads(): void
    {
        $withMessage = WiException::fromResponse(400, '{"error":"bad_input","message":"Bad input"}');
        $this->assertSame('Bad input', $withMessage->getMessage());
        $this->assertSame('bad_input', $withMessage->errorCode);

        $withCode = WiException::fromResponse(400, '{"error":"boom","code":"invalid_input"}');
        $this->assertSame('boom', $withCode->getMessage());
        $this->assertSame('invalid_input', $withCode->errorCode);
    }

    public function testRetryAfterFromTheBodyWinsOverTheHeader(): void
    {
        $e = WiException::fromResponse(
            429,
            '{"error":{"code":"send_rate_exceeded","message":"x","retryAfterSeconds":12}}',
            '99',
        );
        $this->assertSame(12, $e->retryAfterSeconds);
    }

    public function testRetryAfterAsDeltaSecondsAndAsHttpDate(): void
    {
        $now = 1_800_000_000;
        $this->assertSame(30, WiException::fromResponse(503, '', '30', $now)->retryAfterSeconds);

        $date = gmdate('D, d M Y H:i:s \G\M\T', $now + 90);
        $this->assertSame(90, WiException::fromResponse(503, '', $date, $now)->retryAfterSeconds);

        $past = gmdate('D, d M Y H:i:s \G\M\T', $now - 90);
        $this->assertSame(0, WiException::fromResponse(503, '', $past, $now)->retryAfterSeconds);

        $this->assertNull(WiException::fromResponse(503, '', 'soon', $now)->retryAfterSeconds);
        $this->assertNull(WiException::fromResponse(503, '', null, $now)->retryAfterSeconds);
    }

    public function testNonJsonBodyKeepsTheStatus(): void
    {
        $e = WiException::fromResponse(502, '<html>bad gateway</html>');
        $this->assertSame('HTTP 502', $e->getMessage());
        $this->assertSame('', $e->errorCode);
        $this->assertSame([], $e->details);
    }

    public function testRateLimitedIsStatus429(): void
    {
        $this->assertTrue((new WiException('x', 429))->isRateLimited());
        $this->assertFalse((new WiException('x', 503))->isRateLimited());
    }
}
