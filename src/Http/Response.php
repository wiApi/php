<?php

declare(strict_types=1);

namespace WiApi\Http;

use WiApi\Exception\WiException;

/**
 * The answer to a {@see Request}.
 */
final class Response
{
    /** @var array<string, string> lower-case header name => value */
    public readonly array $headers;

    /** @param array<string, string> $headers Header name (any case) => value */
    public function __construct(
        public readonly int $status,
        public readonly string $body = '',
        array $headers = [],
    ) {
        $lower = [];
        foreach ($headers as $name => $value) {
            $lower[strtolower((string) $name)] = $value;
        }
        $this->headers = $lower;
    }

    /** Value of a header, looked up case-insensitively. */
    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /**
     * Body decoded as JSON. An empty body (or `null`) is an empty array.
     *
     * @return array<mixed>
     * @throws WiException when a successful response does not carry valid JSON
     */
    public function json(): array
    {
        if ($this->body === '' || $this->body === 'null') {
            return [];
        }
        try {
            $decoded = json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new WiException('Invalid JSON response: ' . $e->getMessage(), $this->status, '', $e);
        }
        return is_array($decoded) ? $decoded : [];
    }
}
