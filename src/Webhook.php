<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Exception\WiException;

/**
 * Webhook utilities for verifying and parsing wi-api webhook events.
 *
 * The server signs every delivery with HMAC-SHA256 and sends:
 *   x-wi-signature-v2: t=<unix seconds>,v1=<hex>   (HMAC of "<t>.<rawBody>", replay-protected)
 *   x-wi-signature:    sha256=<hex>                (HMAC of the raw body only, legacy)
 *
 * Use {@see Webhook::verifyWebhook()} / {@see Webhook::verifyDelivery()}: they check the v2 timestamp
 * and reject a delivery that carries only the legacy signature. Verify over the exact raw bytes
 * received (`file_get_contents('php://input')`), never over re-encoded JSON.
 *
 * `receipt` events carry `data.status` ("delivered" | "read" | "played", absent on
 * types that say nothing about delivery), `data.rawType` (raw WhatsApp type, same as
 * `data.type`) and `data.messageIds` (one receipt can acknowledge several messages).
 */
class Webhook
{
    /** Default max age of the signed timestamp, in seconds (5 minutes). */
    public const DEFAULT_TOLERANCE_SECONDS = 300;

    /**
     * Verify a delivery with replay protection, without throwing.
     *
     * Checks `x-wi-signature-v2` (HMAC-SHA256 of "<t>.<rawBody>") and rejects it when `t` is
     * further than `$toleranceSeconds` from now, so a captured request cannot be replayed later
     * and a tampered timestamp fails the signature. A malformed v2 header is rejected, never
     * downgraded to the legacy signature. An empty secret never verifies.
     *
     * Without a v2 header the delivery is rejected: the legacy `x-wi-signature` signs the body
     * only, so a captured delivery could be replayed forever and anyone could strip v2 to get
     * there. Pass `$allowLegacySignature = true` only for a webhook registered with an old server.
     *
     * @param string               $rawBody              Raw request body, exactly as received
     * @param array<string,string> $headers              Request headers (any case), e.g. getallheaders()
     * @param string               $secret               Your webhook secret
     * @param int                  $toleranceSeconds     Max age/skew of the timestamp (default 300)
     * @param int|null             $now                  Current unix time; for tests
     * @param bool                 $allowLegacySignature Accept a delivery signed only with `x-wi-signature` (default false)
     */
    public static function verifyWebhook(
        string $rawBody,
        array $headers,
        string $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        ?int $now = null,
        bool $allowLegacySignature = false,
    ): bool {
        if ($secret === '') {
            return false;
        }

        $lower = [];
        foreach ($headers as $name => $value) {
            $lower[strtolower((string) $name)] = is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
        }

        if (!array_key_exists('x-wi-signature-v2', $lower)) {
            $legacy = $lower['x-wi-signature'] ?? '';
            return $allowLegacySignature && $legacy !== '' && self::verifySignature($rawBody, $legacy, $secret);
        }

        $t = null;
        $v1 = null;
        foreach (explode(',', $lower['x-wi-signature-v2']) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $t = trim($value);
            } elseif ($key === 'v1') {
                $v1 = trim($value);
            }
        }
        if ($t === null || $v1 === null || $v1 === '' || !preg_match('/^-?\d+$/', $t)) {
            return false;
        }

        if (abs(($now ?? time()) - (int) $t) > $toleranceSeconds) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $t . '.' . $rawBody, $secret), $v1);
    }

    /**
     * Like {@see Webhook::verifyWebhook()} but returns the parsed event.
     *
     * @param array<string,string> $headers
     * @return array<string, mixed>
     * @throws WiException with status 401 if verification fails, 400 if the body is not JSON
     */
    public static function verifyDelivery(
        string $rawBody,
        array $headers,
        string $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
        ?int $now = null,
        bool $allowLegacySignature = false,
    ): array {
        if (!self::verifyWebhook($rawBody, $headers, $secret, $toleranceSeconds, $now, $allowLegacySignature)) {
            throw new WiException('Invalid webhook signature', 401, 'INVALID_SIGNATURE');
        }
        return self::parseEvent($rawBody);
    }

    /**
     * Verify the legacy body-only signature and return the parsed event (no replay protection).
     *
     * @deprecated Use {@see Webhook::verifyDelivery()}, which checks `x-wi-signature-v2` with replay protection.
     *
     * @param string $body      Raw request body (file_get_contents('php://input'))
     * @param string $signature Value of the x-wi-signature header
     * @param string $secret    Your webhook secret
     * @return array<string, mixed> Parsed webhook event
     * @throws WiException with status 401 if the signature is invalid
     */
    public static function verify(string $body, string $signature, string $secret): array
    {
        trigger_error(
            'WiApi\\Webhook::verify() checks only the legacy x-wi-signature, which a captured delivery can replay forever; use Webhook::verifyDelivery()',
            E_USER_DEPRECATED,
        );
        if (!self::verifySignature($body, $signature, $secret)) {
            throw new WiException('Invalid webhook signature', 401, 'INVALID_SIGNATURE');
        }
        return self::parseEvent($body);
    }

    /**
     * Verify an HMAC-SHA256 webhook signature without throwing. This is the legacy body-only
     * signature (no timestamp, no replay protection); {@see Webhook::verifyWebhook()} is the
     * check to use on a delivery.
     *
     * @param string $body      Raw request body
     * @param string $signature Value of the x-wi-signature header (sha256=<hex>)
     * @param string $secret    Your webhook secret
     */
    public static function verifySignature(string $body, string $signature, string $secret): bool
    {
        // Expect "sha256=<hex>"
        if (!str_starts_with($signature, 'sha256=')) {
            return false;
        }

        $providedHex = substr($signature, 7);
        if ($providedHex === '') {
            return false;
        }

        if ($secret === '') {
            return false;
        }

        $expectedHex = hash_hmac('sha256', $body, $secret);

        // Constant-time comparison to prevent timing attacks
        return hash_equals($expectedHex, $providedHex);
    }

    /**
     * Parse a raw webhook body into an event array without signature verification.
     *
     * @return array<string, mixed>
     * @throws WiException if the body is not valid JSON
     */
    public static function parseEvent(string $body): array
    {
        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new WiException('Invalid webhook payload: ' . $e->getMessage(), 400, 'INVALID_PAYLOAD', $e);
        }

        return is_array($decoded) ? $decoded : [];
    }
}
