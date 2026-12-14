<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** Answer of {@see \WiApi\Groups::updateParticipants()}. */
final class UpdateParticipantsResult
{
    /** True only when every member was applied; check `participants` for each one. */
    public readonly bool $success;
    /** @var list<ParticipantResult> */
    public readonly array $participants;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->success = Field::bool($data, 'success') ?? false;
        $this->participants = Field::list($data, 'participants', static fn (array $p) => new ParticipantResult($p)) ?? [];
    }
}
