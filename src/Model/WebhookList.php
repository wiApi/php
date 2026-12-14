<?php

declare(strict_types=1);

namespace WiApi\Model;

/** One page of {@see \WiApi\Webhooks::list()}. */
final class WebhookList
{
    /**
     * @param list<WebhookRegistration> $webhooks
     * @param string|null $nextCursor `X-Next-Cursor`: pass it as `cursor` for the next page; null on the last page
     */
    public function __construct(
        public readonly array $webhooks,
        public readonly ?string $nextCursor,
    ) {
    }
}
