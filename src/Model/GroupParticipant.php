<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** A member of a group, as listed in `participantList` (or the session itself, as `me`). */
final class GroupParticipant
{
    /** Main address; may be `@lid`. */
    public readonly string $jid;
    /** `@lid` form, when known. */
    public readonly ?string $lid;
    /** Phone JID, when known. */
    public readonly ?string $pn;
    public readonly bool $isAdmin;
    public readonly bool $isSuperAdmin;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->jid = Field::string($data, 'jid') ?? '';
        $this->lid = Field::string($data, 'lid');
        $this->pn = Field::string($data, 'pn');
        $this->isAdmin = Field::bool($data, 'isAdmin') ?? false;
        $this->isSuperAdmin = Field::bool($data, 'isSuperAdmin') ?? false;
    }
}
