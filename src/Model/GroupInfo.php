<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** A group's details: members, admins, settings and the session's own role. `$raw` keeps extra fields. */
final class GroupInfo
{
    public readonly string $jid;
    public readonly string $name;
    public readonly ?string $topic;
    /** Member count. */
    public readonly int $participants;
    /** Only admins send messages. */
    public readonly bool $announce;
    /** Only admins edit name, topic and photo. */
    public readonly bool $locked;
    /** One of {@see \WiApi\Enum\MemberAddMode}, or a value a newer server added. */
    public readonly ?string $memberAddMode;
    public readonly ?bool $joinApprovalRequired;
    public readonly ?string $owner;
    public readonly ?string $created;
    /** @var list<string>|null */
    public readonly ?array $admins;
    /** Role of the session in the group. */
    public readonly ?GroupParticipant $me;
    public readonly ?string $pictureUrl;
    /** @var list<GroupParticipant>|null */
    public readonly ?array $participantList;
    /** @var array<mixed> */
    public readonly array $raw;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->jid = Field::string($data, 'jid') ?? '';
        $this->name = Field::string($data, 'name') ?? '';
        $this->topic = Field::string($data, 'topic');
        $this->participants = Field::int($data, 'participants') ?? 0;
        $this->announce = Field::bool($data, 'announce') ?? false;
        $this->locked = Field::bool($data, 'locked') ?? false;
        $this->memberAddMode = Field::string($data, 'memberAddMode');
        $this->joinApprovalRequired = Field::bool($data, 'joinApprovalRequired');
        $this->owner = Field::string($data, 'owner');
        $this->created = Field::string($data, 'created');
        $this->admins = Field::strings($data, 'admins');
        $me = Field::array($data, 'me');
        $this->me = $me === null ? null : new GroupParticipant($me);
        $this->pictureUrl = Field::string($data, 'pictureUrl');
        $this->participantList = Field::list($data, 'participantList', static fn (array $p) => new GroupParticipant($p));
        $this->raw = $data;
    }
}
