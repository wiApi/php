<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** Outcome for one member of {@see \WiApi\Groups::updateParticipants()}. */
final class ParticipantResult
{
    public readonly string $jid;
    /** Phone JID, when known. */
    public readonly ?string $pn;
    public readonly bool $success;
    /** WhatsApp's code when it failed: 403 privacy or not allowed, 404 not on WhatsApp, 409 already a member. */
    public readonly ?int $status;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->jid = Field::string($data, 'jid') ?? '';
        $this->pn = Field::string($data, 'pn');
        $this->success = Field::bool($data, 'success') ?? false;
        $this->status = Field::int($data, 'status');
    }
}
