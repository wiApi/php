<?php

declare(strict_types=1);

namespace WiApi\Http;

/**
 * Sends one HTTP request and returns the answer, whatever its status.
 *
 * {@see CurlTransport} is the default. Pass your own to {@see \WiApi\Wi} to
 * route requests elsewhere or to capture them in tests without network.
 */
interface Transport
{
    /**
     * @throws \WiApi\Exception\WiException when no HTTP answer arrived (DNS, connection, timeout)
     */
    public function send(Request $request): Response;
}
