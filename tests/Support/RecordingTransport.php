<?php

declare(strict_types=1);

namespace WiApi\Tests\Support;

use WiApi\Http\Request;
use WiApi\Http\Response;
use WiApi\Http\Transport;

/**
 * Transport that answers from a queue (the last answer repeats) and records every request,
 * so a test sees method, URL, headers and body without network.
 */
final class RecordingTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];
    /** @var list<Response|\Throwable> */
    private array $queue;
    private int $calls = 0;

    /** @param Response|\Throwable|list<Response|\Throwable> $responses */
    public function __construct(Response|\Throwable|array $responses = new Response(200, '{}'))
    {
        $this->queue = is_array($responses) ? $responses : [$responses];
    }

    /** A JSON answer. @param array<mixed> $body @param array<string, string> $headers */
    public static function json(array $body, int $status = 200, array $headers = []): Response
    {
        return new Response($status, json_encode($body, JSON_THROW_ON_ERROR), $headers);
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;
        $next = $this->queue[min($this->calls++, count($this->queue) - 1)];
        if ($next instanceof \Throwable) {
            throw $next;
        }
        return $next;
    }

    public function last(): Request
    {
        return $this->requests[count($this->requests) - 1];
    }

    /** JSON body of the last request. @return array<mixed> */
    public function lastBody(): array
    {
        return json_decode((string) $this->last()->body, true, 512, JSON_THROW_ON_ERROR);
    }
}
