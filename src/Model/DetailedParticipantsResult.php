<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** Answer of {@see \WiApi\Groups::participantsDetailed()}. */
final class DetailedParticipantsResult
{
    public readonly string $groupJid;
    /** @var list<DetailedParticipant> */
    public readonly array $participants;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->groupJid = Field::string($data, 'groupJid') ?? '';
        $this->participants = Field::list($data, 'participants', static fn (array $p) => new DetailedParticipant($p)) ?? [];
    }
}
