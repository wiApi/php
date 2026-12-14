<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Exception\WiException;
use WiApi\Http\CurlTransport;
use WiApi\Http\Request;
use WiApi\Http\Response;
use WiApi\Http\Transport;

class Wi
{
    private readonly string $baseUrl;
    private readonly Transport $transport;

    /** Upload files once and send them by `mediaId`. */
    public readonly Media $media;

    /**
     * @param int $timeout Request timeout in seconds
     * @param Transport|null $transport How requests reach the network; default {@see CurlTransport}.
     *                                  Inject one in tests to capture requests without network.
     */
    public function __construct(
        public readonly string $apiKey,
        string $baseUrl = 'https://endpoint.wi.api.br',
        public readonly int $timeout = 30,
        ?Transport $transport = null,
    ) {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('wi-api: apiKey is required');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->transport = $transport ?? new CurlTransport();
        $this->media = new Media($this);
    }

    /**
     * Get a Session client scoped to the given session ID (or name).
     *
     * @example
     * $session = $wi->session('my-instance');
     * $msg = $session->sendText(to: '5511999999999', text: 'Hello!');
     */
    public function session(string $id): Session
    {
        return new Session($id, $this);
    }

    /**
     * Execute an API request and decode the JSON body.
     *
     * @param array<string, mixed>|null $body
     * @param array<string, scalar|null> $query Null values are left out; booleans become `true`/`false`
     * @return array<mixed> the decoded body; empty for an empty 2xx body
     * @throws WiException on a non-2xx answer or a network error
     * @internal
     */
    public function request(
        string $method,
        string $path,
        ?array $body = null,
        array $query = [],
        ?string $instance = null,
        ?string $idempotencyKey = null,
        ?int $timeout = null,
    ): array {
        return $this->execute($method, $path, $body, $query, $instance, $idempotencyKey, $timeout)->json();
    }

    /**
     * Like {@see Wi::request()} but returns the whole response, so headers
     * (`X-Total-Count`, `X-Next-Cursor`) stay reachable.
     *
     * @param array<string, mixed>|null $body
     * @param array<string, scalar|null> $query
     * @param string|null $instance Session for the routes outside `/sessions/{id}`; sent as the
     *                              `session_id` query parameter (a header cannot carry non-Latin-1 names)
     * @param int|null $timeout Seconds; overrides the client timeout
     * @throws WiException on a non-2xx answer or a network error
     * @internal
     */
    public function execute(
        string $method,
        string $path,
        ?array $body = null,
        array $query = [],
        ?string $instance = null,
        ?string $idempotencyKey = null,
        ?int $timeout = null,
    ): Response {
        if ($instance !== null) {
            $query = ['session_id' => $instance] + $query;
        }

        $url = $this->baseUrl . $path;
        $queryString = self::queryString($query);
        if ($queryString !== '') {
            $url .= '?' . $queryString;
        }

        $headers = ['x-api-key' => $this->apiKey, 'Accept' => 'application/json'];
        $json = null;
        if ($body !== null) {
            // An empty PHP array would encode as `[]`, never as an empty object.
            $json = json_encode($body === [] ? new \stdClass() : $body, JSON_THROW_ON_ERROR);
            $headers['Content-Type'] = 'application/json';
        }
        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $response = $this->transport->send(new Request(
            strtoupper($method),
            $url,
            $headers,
            $json,
            $timeout ?? $this->timeout,
            $this->timeout,
        ));

        if (!$response->ok()) {
            throw WiException::fromResponse($response->status, $response->body, $response->header('retry-after'));
        }

        return $response;
    }

    /**
     * Send bytes to a signed upload URL (`PUT` unless the server names another method). No API key goes there: the URL is the credential.
     *
     * @param array<string, string> $headers exactly the headers the server asked for
     * @throws WiException on a non-2xx answer or a network error
     * @internal
     */
    public function put(string $url, array $headers, string $bytes, int $timeout, string $method = 'PUT'): Response
    {
        $response = $this->transport->send(new Request(strtoupper($method), $url, $headers, $bytes, $timeout, $this->timeout));
        if (!$response->ok()) {
            throw WiException::fromResponse($response->status, $response->body, $response->header('retry-after'));
        }
        return $response;
    }

    /** @param array<string, scalar|null> $query */
    private static function queryString(array $query): string
    {
        $parts = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            $value = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
            $parts[] = rawurlencode((string) $key) . '=' . rawurlencode($value);
        }
        return implode('&', $parts);
    }
}
