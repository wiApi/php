<?php

declare(strict_types=1);

namespace WiApi\Exception;

/**
 * Every failure of the SDK: a non-2xx answer, a network error, an invalid
 * webhook. `$statusCode` is the HTTP status (0 when none arrived) and
 * `$errorCode` the API's stable `error.code` (see {@see WiErrorCode}), `''`
 * when there is none.
 */
class WiException extends \RuntimeException
{
    /**
     * @param int|null $retryAfterSeconds Seconds to wait before retrying, when the server said
     * @param array<string, mixed> $details Extra fields of the error body besides `code` and `message`
     */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly string $errorCode = '',
        ?\Throwable $previous = null,
        public readonly ?int $retryAfterSeconds = null,
        public readonly array $details = [],
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /** True for `429`: wait `$retryAfterSeconds` and repeat. */
    public function isRateLimited(): bool
    {
        return $this->statusCode === 429;
    }

    /**
     * Build the exception from a non-2xx answer.
     *
     * Reads `{"error": {"code", "message", ...extra}}` and the legacy flat
     * `{"error": "code", "message": "text"}`. `retryAfterSeconds` comes from the
     * body, else from the `Retry-After` header (delta-seconds or an HTTP date).
     *
     * @param string|null $retryAfterHeader Value of the `Retry-After` header
     * @param int|null $now Current unix time, for tests
     */
    public static function fromResponse(
        int $statusCode,
        string $body,
        ?string $retryAfterHeader = null,
        ?int $now = null,
    ): self {
        $data = json_decode($body, true);
        $message = "HTTP {$statusCode}";
        $errorCode = '';
        $details = [];
        $retryAfter = null;

        if (is_array($data)) {
            $source = $data;
            if (isset($data['error']) && is_array($data['error'])) {
                $source = $data['error'];
                if (isset($source['message']) && is_string($source['message'])) {
                    $message = $source['message'];
                }
                if (isset($source['code']) && is_string($source['code'])) {
                    $errorCode = $source['code'];
                }
            } else {
                // Legacy flat shape: `message` is the text and `error` the code; with no
                // `message`, `error` is the text.
                $hasMessage = isset($data['message']) && is_string($data['message']);
                $error = isset($data['error']) && is_string($data['error']) ? $data['error'] : null;
                if ($hasMessage) {
                    $message = $data['message'];
                } elseif ($error !== null) {
                    $message = $error;
                }
                if (isset($data['code']) && is_string($data['code'])) {
                    $errorCode = $data['code'];
                } elseif ($hasMessage && $error !== null) {
                    $errorCode = $error;
                }
            }

            foreach ($source as $key => $value) {
                if ($key !== 'code' && $key !== 'message' && $key !== 'error') {
                    $details[$key] = $value;
                }
            }
            $fromBody = $source['retryAfterSeconds'] ?? $data['retryAfterSeconds'] ?? null;
            if ((is_int($fromBody) || is_float($fromBody)) && is_finite($fromBody)) {
                $retryAfter = (int) ceil($fromBody);
            }
        }

        $retryAfter ??= self::parseRetryAfter($retryAfterHeader, $now ?? time());

        return new self($message, $statusCode, $errorCode, null, $retryAfter, $details);
    }

    /** `Retry-After` is either delta-seconds or an HTTP date. */
    private static function parseRetryAfter(?string $value, int $now): ?int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            return (int) $value;
        }
        $at = strtotime($value);
        return $at === false ? null : max(0, $at - $now);
    }
}
