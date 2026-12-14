<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** A member with the role the server reports ({@see \WiApi\Groups::participantsDetailed()}). */
final class DetailedParticipant
{
    public readonly string $jid;
    /** One of {@see \WiApi\Enum\GroupRole}, or a value a newer server added. */
    public readonly string $role;
    /** Phone JID, when the server knows it. */
    public readonly ?string $phoneNumber;
    public readonly ?string $lid;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->jid = Field::string($data, 'jid') ?? '';
        $this->role = Field::string($data, 'role') ?? '';
        $this->phoneNumber = Field::string($data, 'phoneNumber');
        $this->lid = Field::string($data, 'lid');
    }
}
