<?php

declare(strict_types=1);

namespace WiApi\Http;

/**
 * One HTTP request handed to a {@see Transport}.
 */
final class Request
{
    /**
     * @param array<string, string> $headers Header name => value, exactly as sent
     * @param int|float $timeout Total time allowed, in seconds
     * @param int|float|null $connectTimeout Time allowed to connect, in seconds (null: same as `$timeout`)
     */
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly array $headers = [],
        public readonly ?string $body = null,
        public readonly int|float $timeout = 30,
        public readonly int|float|null $connectTimeout = null,
    ) {
    }

    /** Value of a header, looked up case-insensitively. */
    public function header(string $name): ?string
    {
        $name = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower((string) $key) === $name) {
                return $value;
            }
        }
        return null;
    }
}
