<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Exception\WiException;

/**
 * Verifies a delivery, then routes it by event name to the handler you registered, with the
 * typed payload and the envelope: `fn(IncomingMessage $message, WebhookEvent $event)`.
 *
 * @example
 * $handler = new WebhookHandler(
 *     secret: $_ENV['WI_WEBHOOK_SECRET'],
 *     onMessage: fn (IncomingMessage $m) => reply($m->chat, $m->text),
 *     onDisconnected: fn (Disconnected $d) => $d->willReconnect || alertOwner($d->reason),
 * );
 * http_response_code($handler->handle(file_get_contents('php://input'), getallheaders()));
 */
final class WebhookHandler
{
    /**
     * @param string $secret Webhook secret for signature verification
     * @param int $toleranceSeconds Max age of the signature timestamp, replay protection (default 300)
     * @param bool $allowLegacySignature Accept a delivery signed only with the legacy `x-wi-signature`
     *        (no timestamp, so it can be replayed). Default false: every current delivery carries `x-wi-signature-v2`
     * @param (callable(WebhookEvent): mixed)|null $onEvent Catch-all, called first for every verified event
     * @param (callable(IncomingMessage, WebhookEvent): mixed)|null $onMessage
     * @param (callable(IncomingMessage, WebhookEvent): mixed)|null $onMessageSent
     * @param (callable(Receipt, WebhookEvent): mixed)|null $onReceipt
     * @param (callable(Connecting, WebhookEvent): mixed)|null $onConnecting
     * @param (callable(Connected, WebhookEvent): mixed)|null $onConnected
     * @param (callable(Disconnected, WebhookEvent): mixed)|null $onDisconnected
     * @param (callable(QrCode, WebhookEvent): mixed)|null $onQr
     * @param (callable(PairingFailed, WebhookEvent): mixed)|null $onPairingFailed
     * @param (callable(PairingSucceeded, WebhookEvent): mixed)|null $onPairingSucceeded
     * @param (callable(PollVote, WebhookEvent): mixed)|null $onPollVote
     * @param (callable(AccountSecurity, WebhookEvent): mixed)|null $onAccountSecurity
     * @param (callable(AccountRestricted, WebhookEvent): mixed)|null $onAccountRestricted
     */
    public function __construct(
        private readonly string $secret,
        private readonly int $toleranceSeconds = Webhook::DEFAULT_TOLERANCE_SECONDS,
        private readonly bool $allowLegacySignature = false,
        private readonly mixed $onEvent = null,
        private readonly mixed $onMessage = null,
        private readonly mixed $onMessageSent = null,
        private readonly mixed $onReceipt = null,
        private readonly mixed $onConnecting = null,
        private readonly mixed $onConnected = null,
        private readonly mixed $onDisconnected = null,
        private readonly mixed $onQr = null,
        private readonly mixed $onPairingFailed = null,
        private readonly mixed $onPairingSucceeded = null,
        private readonly mixed $onPollVote = null,
        private readonly mixed $onAccountSecurity = null,
        private readonly mixed $onAccountRestricted = null,
    ) {
    }

    /**
     * Verify and dispatch one delivery; returns the HTTP status to answer with: `204` handled,
     * `401` invalid signature, `400` the body is not a valid event, `500` a handler threw (the
     * exception is logged with `error_log`, and the server retries the delivery).
     *
     * @param string $rawBody The request body, exactly as received
     * @param array<string,string> $headers Request headers (any case)
     * @param int|null $now Current unix time; for tests
     */
    public function handle(string $rawBody, array $headers, ?int $now = null): int
    {
        if (!Webhook::verifyWebhook($rawBody, $headers, $this->secret, $this->toleranceSeconds, $now, $this->allowLegacySignature)) {
            return 401;
        }

        try {
            $event = WebhookEvent::fromArray(Webhook::parseEvent($rawBody));
        } catch (WiException) {
            return 400;
        }

        try {
            $handler = $this->handlerFor($event->event);
            // A payload the typed class cannot read (a required field missing) is a bad request, not a handler failure.
            $payload = $handler === null ? null : $event->payload();
        } catch (WiException) {
            return 400;
        }

        try {
            if ($this->onEvent !== null) {
                ($this->onEvent)($event);
            }
            if ($handler !== null) {
                $handler($payload, $event);
            }
        } catch (\Throwable $e) {
            error_log('[wi-api] webhook handler error: ' . $e->getMessage());
            return 500;
        }

        return 204;
    }

    /**
     * Route an already verified event to its handler (the catch-all `onEvent` runs first).
     *
     * @throws WiException when the payload lacks a field its typed class requires
     */
    public function dispatch(WebhookEvent $event): void
    {
        if ($this->onEvent !== null) {
            ($this->onEvent)($event);
        }

        $handler = $this->handlerFor($event->event);
        if ($handler !== null) {
            $handler($event->payload(), $event);
        }
    }

    private function handlerFor(string $event): ?callable
    {
        return match ($event) {
            'message' => $this->onMessage,
            'message.sent' => $this->onMessageSent,
            'receipt' => $this->onReceipt,
            'connecting' => $this->onConnecting,
            'connected' => $this->onConnected,
            'disconnected' => $this->onDisconnected,
            'qr' => $this->onQr,
            'pairing.failed' => $this->onPairingFailed,
            'pairing.succeeded' => $this->onPairingSucceeded,
            'poll.vote' => $this->onPollVote,
            'account.security' => $this->onAccountSecurity,
            'account.restricted' => $this->onAccountRestricted,
            default => null,
        };
    }
}
