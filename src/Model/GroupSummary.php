<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/**
 * One group of {@see \WiApi\Groups::list()}. Every field is nullable because
 * `fields` picks which ones come back. `$raw` keeps the whole item, extra
 * fields included.
 */
final class GroupSummary
{
    public readonly ?string $jid;
    public readonly ?string $name;
    public readonly ?string $topic;
    /** Member count. */
    public readonly ?int $participants;
    /** Members, only with `participants: true`. @var list<GroupParticipant>|null */
    public readonly ?array $participantList;
    /** Only admins send messages. */
    public readonly ?bool $announce;
    /** Only admins edit name, topic and photo. */
    public readonly ?bool $locked;
    /** One of {@see \WiApi\Enum\MemberAddMode}, or a value a newer server added. */
    public readonly ?string $memberAddMode;
    public readonly ?bool $joinApprovalRequired;
    /** Search relevance (0 to 1), only with `query`. */
    public readonly ?float $score;
    /** @var array<mixed> */
    public readonly array $raw;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->jid = Field::string($data, 'jid');
        $this->name = Field::string($data, 'name');
        $this->topic = Field::string($data, 'topic');
        $this->participants = Field::int($data, 'participants');
        $this->participantList = Field::list($data, 'participantList', static fn (array $p) => new GroupParticipant($p));
        $this->announce = Field::bool($data, 'announce');
        $this->locked = Field::bool($data, 'locked');
        $this->memberAddMode = Field::string($data, 'memberAddMode');
        $this->joinApprovalRequired = Field::bool($data, 'joinApprovalRequired');
        $this->score = Field::float($data, 'score');
        $this->raw = $data;
    }
}
