<?php

declare(strict_types=1);

namespace WiApi\Model;

/** Answer of {@see \WiApi\Groups::list()}. */
final class GroupList
{
    /**
     * @param list<GroupSummary> $groups
     * @param int|null $total `X-Total-Count`: total before pagination. Only present with
     *                        `query`, `fields`, `limit` or `offset`; null otherwise.
     */
    public function __construct(
        public readonly array $groups,
        public readonly ?int $total,
    ) {
    }
}
