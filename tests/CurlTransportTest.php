<?php

declare(strict_types=1);

namespace WiApi\Tests;

use PHPUnit\Framework\TestCase;
use WiApi\Exception\WiException;
use WiApi\Http\CurlTransport;
use WiApi\Http\Request;
use WiApi\Wi;

/** The real curl transport against a local `php -S` server: no network beyond 127.0.0.1. */
class CurlTransportTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            return;
        }
        self::$port = (int) substr((string) stream_socket_get_name($socket, false), strrpos((string) stream_socket_get_name($socket, false), ':') + 1);
        fclose($socket);

        $process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/Support/echo-router.php'],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
        );
        if (!is_resource($process)) {
            self::$port = 0;
            return;
        }
        self::$server = $process;

        for ($i = 0; $i < 50; $i++) {
            $c = @fsockopen('127.0.0.1', self::$port, $errno, $errstr, 0.1);
            if ($c !== false) {
                fclose($c);
                return;
            }
            usleep(100_000);
        }
        self::$port = 0;
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
            self::$server = null;
        }
    }

    protected function setUp(): void
    {
        if (self::$port === 0) {
            $this->markTestSkipped('cannot start a local PHP server');
        }
    }

    private function url(string $path = '/echo'): string
    {
        return 'http://127.0.0.1:' . self::$port . $path;
    }

    public function testSendsMethodHeadersAndBodyAndReadsHeaders(): void
    {
        $r = (new CurlTransport())->send(new Request('PATCH', $this->url('/echo?a=1'), ['x-api-key' => 'k', 'Content-Type' => 'application/json'], '{"a":1}', 5));
        $echo = json_decode($r->body, true);

        $this->assertSame(200, $r->status);
        $this->assertSame('5', $r->header('X-Total-Count'));
        $this->assertSame('PATCH', $echo['method']);
        $this->assertSame('/echo?a=1', $echo['uri']);
        $this->assertSame('k', $echo['headers']['x-api-key']);
        $this->assertSame('{"a":1}', $echo['body']);
    }

    public function testPostWithoutBodyAndNon2xxStatusIsReturnedNotThrown(): void
    {
        $r = (new CurlTransport())->send(new Request('POST', $this->url('/limited'), [], null, 5));
        $this->assertSame(429, $r->status);
        $this->assertSame('9', $r->header('retry-after'));
        $this->assertSame('', json_decode($r->body, true)['body']);
    }

    public function testClientRaisesWiExceptionWithRetryAfterFromTheRealHeader(): void
    {
        $wi = new Wi('key', 'http://127.0.0.1:' . self::$port . '/limited', 5);
        try {
            $wi->session('s')->sendText('55', 'hi');
            $this->fail('expected WiException');
        } catch (WiException $e) {
            $this->assertSame(429, $e->statusCode);
            $this->assertSame(9, $e->retryAfterSeconds);
            $this->assertTrue($e->isRateLimited());
        }
    }

    public function testTimeoutIsAWiException(): void
    {
        $this->expectException(WiException::class);
        (new CurlTransport())->send(new Request('GET', $this->url('/slow'), [], null, 1));
    }
}
