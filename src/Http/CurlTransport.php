<?php

declare(strict_types=1);

namespace WiApi\Http;

use WiApi\Exception\WiException;

/**
 * {@see Transport} over ext-curl. Never follows redirects.
 */
final class CurlTransport implements Transport
{
    public function send(Request $request): Response
    {
        $ch = curl_init($request->url);
        if ($ch === false) {
            throw new WiException('Failed to initialize cURL');
        }

        $headers = [];
        foreach ($request->headers as $name => $value) {
            $headers[] = $name . ': ' . $value;
        }
        // Without this curl sends `Expect: 100-continue` on large bodies and some proxies stall.
        $headers[] = 'Expect:';

        $responseHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => (int) ceil($request->timeout * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) ceil(($request->connectTimeout ?? $request->timeout) * 1000),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CUSTOMREQUEST  => strtoupper($request->method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders): int {
                $length = strlen($line);
                if (str_starts_with($line, 'HTTP/')) {
                    $responseHeaders = []; // a new status line starts a new header block (e.g. after 100-continue)
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower(trim($name))] = trim($value);
                }
                return $length;
            },
        ]);

        if ($request->body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $request->body);
        } elseif (strtoupper($request->method) === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, '');
        }

        $body = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if ($body === false) {
            throw new WiException('cURL error: ' . $error);
        }

        return new Response($status, (string) $body, $responseHeaders);
    }
}
