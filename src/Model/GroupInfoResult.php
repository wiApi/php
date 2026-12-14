<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** Answer of {@see \WiApi\Groups::create()}, {@see \WiApi\Groups::info()} and {@see \WiApi\Groups::inviteInfo()}. */
final class GroupInfoResult
{
    public readonly bool $success;
    public readonly GroupInfo $group;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->success = Field::bool($data, 'success') ?? false;
        $this->group = new GroupInfo(Field::array($data, 'group') ?? []);
    }
}
