<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** One delivery attempt record of a webhook ({@see \WiApi\Webhooks::deliveries()}). */
final class WebhookDelivery
{
    /** Same value as the `x-wi-delivery-id` header of the delivery. */
    public readonly string $id;
    public readonly string $event;
    /** `delivered`, `failed` or a value a newer server added. */
    public readonly string $status;
    public readonly ?int $statusCode;
    public readonly int $attempts;
    public readonly ?string $error;
    public readonly string $createdAt;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->id = Field::string($data, 'id') ?? '';
        $this->event = Field::string($data, 'event') ?? '';
        $this->status = Field::string($data, 'status') ?? '';
        $this->statusCode = Field::int($data, 'statusCode');
        $this->attempts = Field::int($data, 'attempts') ?? 0;
        $this->error = Field::string($data, 'error');
        $this->createdAt = Field::string($data, 'createdAt') ?? '';
    }
}
