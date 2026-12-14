<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\Field;
use WiApi\Model\WebhookDelivery;
use WiApi\Model\WebhookList;
use WiApi\Model\WebhookRegistration;

/**
 * Webhook registrations of a session (`$session->webhooks`). Verifying what
 * arrives at your URL is {@see Webhook}.
 */
class Webhooks
{
    /** Keys {@see Webhooks::update()} accepts. */
    private const UPDATE_KEYS = ['url', 'secret', 'events', 'headers', 'active', 'retryCount', 'label', 'legacySignatures'];

    public function __construct(
        private readonly string $session,
        private readonly Wi $client,
    ) {
    }

    /**
     * One page of the session's webhooks, newest first, without `secret`.
     *
     * @param bool|null $mine Only the webhooks created by this key
     * @param int|null $limit Items per page (1 to 500, default 200)
     * @param string|null $cursor `nextCursor` of the previous page
     */
    public function list(?bool $mine = null, ?int $limit = null, ?string $cursor = null): WebhookList
    {
        $response = $this->client->execute('GET', '/webhooks', query: [
            'sessionId' => $this->session,
            'mine' => $mine === true ? true : null,
            'limit' => $limit,
            'cursor' => $cursor,
        ]);

        $webhooks = [];
        foreach ($response->json() as $item) {
            if (is_array($item)) {
                $webhooks[] = new WebhookRegistration($item);
            }
        }

        return new WebhookList($webhooks, $response->header('x-next-cursor'));
    }

    /**
     * Register a webhook. Without `$secret` the SDK generates one (32 random bytes as 64 hex
     * characters), so every delivery is signed: the server never generates a secret and an
     * unsigned delivery cannot be verified. The secret is only returned here: store it.
     *
     * @param list<string>|null $events Names from {@see \WiApi\Enum\WebhookEventType}; without them the
     *        server subscribes `message`, `connected` and `disconnected`
     * @param array<string, string>|null $headers Extra headers sent on each delivery
     * @param int|null $retryCount Retries after the first failure, 0 to 10 (default 3)
     * @param string|null $label Free name, up to 100 characters
     * @param bool|null $legacySignatures false sends only `x-wi-signature-v2`
     */
    public function create(
        string $url,
        ?string $secret = null,
        ?array $events = null,
        ?array $headers = null,
        ?int $retryCount = null,
        ?string $label = null,
        ?bool $legacySignatures = null,
    ): WebhookRegistration {
        $data = $this->client->request('POST', '/webhooks', Field::compact([
            'sessionId' => $this->session,
            'url' => $url,
            'secret' => $secret ?? bin2hex(random_bytes(32)),
            'events' => $events,
            'headers' => $headers,
            'retryCount' => $retryCount,
            'label' => $label,
            'legacySignatures' => $legacySignatures,
        ]));

        return new WebhookRegistration($data);
    }

    /**
     * Change a webhook. Only the keys you pass change; `'label' => null` clears the label.
     *
     * @param array{url?: string, secret?: string, events?: list<string>, headers?: array<string, string>,
     *              active?: bool, retryCount?: int, label?: string|null, legacySignatures?: bool} $params
     *        `active => false` pauses deliveries without deleting; `true` reactivates a paused webhook
     * @throws \InvalidArgumentException on a key that is not one of those
     */
    public function update(string $webhookId, array $params): WebhookRegistration
    {
        $unknown = array_diff(array_keys($params), self::UPDATE_KEYS);
        if ($unknown !== []) {
            throw new \InvalidArgumentException('wi-api: unknown webhook field(s): ' . implode(', ', $unknown));
        }

        return new WebhookRegistration($this->client->request('PATCH', '/webhooks/' . rawurlencode($webhookId), $params));
    }

    /** @return array{deleted: bool, id: string} */
    public function delete(string $webhookId): array
    {
        return $this->client->request('DELETE', '/webhooks/' . rawurlencode($webhookId));
    }

    /**
     * Recent deliveries of a webhook (the latest 50 that match the filters). After
     * downtime, filter by `$since` and replay what is missing.
     *
     * @param \DateTimeInterface|string|null $since Only deliveries created from this instant (RFC 3339 string or a date)
     * @param string|null $event Only deliveries of this event
     * @return list<WebhookDelivery>
     */
    public function deliveries(string $webhookId, \DateTimeInterface|string|null $since = null, ?string $event = null): array
    {
        if ($since instanceof \DateTimeInterface) {
            $since = \DateTimeImmutable::createFromInterface($since)
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format('Y-m-d\TH:i:s.v\Z');
        }

        $data = $this->client->request('GET', '/webhooks/' . rawurlencode($webhookId) . '/deliveries', query: [
            'since' => $since,
            'event' => $event,
        ]);

        $deliveries = [];
        foreach ($data as $item) {
            if (is_array($item)) {
                $deliveries[] = new WebhookDelivery($item);
            }
        }
        return $deliveries;
    }

    /**
     * Send the original payload of a delivery again, with the same delivery ID.
     *
     * @return array{id: string, replayed: bool, statusCode?: int|null, error?: string|null}
     */
    public function replay(string $webhookId, string $deliveryId): array
    {
        return $this->client->request(
            'POST',
            '/webhooks/' . rawurlencode($webhookId) . '/deliveries/' . rawurlencode($deliveryId) . '/replay',
        );
    }
}
