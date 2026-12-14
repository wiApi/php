<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/**
 * A webhook registered on a session ({@see \WiApi\Webhooks}). Not to be
 * confused with {@see \WiApi\Webhook}, which verifies deliveries.
 */
final class WebhookRegistration
{
    public readonly string $id;
    public readonly string $sessionId;
    public readonly string $url;
    /** Only in the answer of {@see \WiApi\Webhooks::create()}. Store it: later answers carry only `hasSecret` and `secretFingerprint`. */
    public readonly ?string $secret;
    public readonly bool $hasSecret;
    /** First 8 hex characters of the SHA-256 of the secret. */
    public readonly ?string $secretFingerprint;
    public readonly ?string $label;
    public readonly ?string $createdByKeyId;
    /** @var list<string> */
    public readonly array $events;
    public readonly int $retryCount;
    /** True: deliveries also carry the legacy body-only signature. */
    public readonly ?bool $legacySignatures;
    public readonly bool $active;
    /** `active`, `inactive`, `failed`, `paused` or a value a newer server added. */
    public readonly ?string $status;
    public readonly ?string $pausedReason;
    public readonly ?string $pausedAt;
    public readonly ?string $lastTriggeredAt;
    public readonly ?string $lastSuccessAt;
    public readonly ?string $lastFailureAt;
    public readonly ?int $consecutiveFailures;
    public readonly ?string $lastError;
    public readonly ?string $createdAt;
    public readonly ?string $updatedAt;
    /** @var array<mixed> */
    public readonly array $raw;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->id = Field::string($data, 'id') ?? '';
        $this->sessionId = Field::string($data, 'sessionId') ?? '';
        $this->url = Field::string($data, 'url') ?? '';
        $this->secret = Field::string($data, 'secret');
        $this->hasSecret = Field::bool($data, 'hasSecret') ?? false;
        $this->secretFingerprint = Field::string($data, 'secretFingerprint');
        $this->label = Field::string($data, 'label');
        $this->createdByKeyId = Field::string($data, 'createdByKeyId');
        $this->events = Field::strings($data, 'events') ?? [];
        $this->retryCount = Field::int($data, 'retryCount') ?? 0;
        $this->legacySignatures = Field::bool($data, 'legacySignatures');
        $this->active = Field::bool($data, 'active') ?? false;
        $this->status = Field::string($data, 'status');
        $this->pausedReason = Field::string($data, 'pausedReason');
        $this->pausedAt = Field::string($data, 'pausedAt');
        $this->lastTriggeredAt = Field::string($data, 'lastTriggeredAt');
        $this->lastSuccessAt = Field::string($data, 'lastSuccessAt');
        $this->lastFailureAt = Field::string($data, 'lastFailureAt');
        $this->consecutiveFailures = Field::int($data, 'consecutiveFailures');
        $this->lastError = Field::string($data, 'lastError');
        $this->createdAt = Field::string($data, 'createdAt');
        $this->updatedAt = Field::string($data, 'updatedAt');
        $this->raw = $data;
    }
}
