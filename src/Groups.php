<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Exception\WiException;
use WiApi\Internal\Field;
use WiApi\Model\DetailedParticipantsResult;
use WiApi\Model\GroupInfoResult;
use WiApi\Model\GroupList;
use WiApi\Model\GroupSummary;
use WiApi\Model\UpdateParticipantsResult;

/**
 * Group routes of a session (`$session->groups`). The session is sent as the
 * `session_id` query parameter. Most changes need the session to be a group
 * admin; WhatsApp refusals come back as `403` (`chat_refused`, `forbidden`).
 *
 * Simple acknowledgements are returned as the decoded body (`['success' => true]`).
 */
class Groups
{
    public function __construct(
        private readonly string $session,
        private readonly Wi $client,
    ) {
    }

    /**
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    private function post(string $path, array $body): array
    {
        return $this->client->request('POST', $path, $body, instance: $this->session);
    }

    /**
     * List the session's groups (`GET /sessions/{id}/groups`). With `$query` the
     * results are sorted by relevance (`score`); with `$query`, `$fields`, `$limit`
     * or `$offset` the server paginates and `total` carries `X-Total-Count`.
     *
     * @param string|null $query Search by name (or number, 4+ digits)
     * @param list<string>|null $fields Fields of each item, e.g. `['jid', 'name']` (max 200 per page)
     * @param bool|null $participants true includes each group's member list; false only the count
     */
    public function list(
        ?string $query = null,
        ?array $fields = null,
        ?bool $participants = null,
        ?int $limit = null,
        ?int $offset = null,
    ): GroupList {
        $response = $this->client->execute('GET', '/sessions/' . rawurlencode($this->session) . '/groups', query: [
            'query' => $query,
            'fields' => $fields === null ? null : implode(',', $fields),
            'participants' => $participants,
            'limit' => $limit,
            'offset' => $offset,
        ]);

        $data = $response->json();
        $items = array_is_list($data) ? $data : (is_array($data['groups'] ?? null) ? $data['groups'] : []);
        $groups = [];
        foreach ($items as $item) {
            if (is_array($item)) {
                $groups[] = new GroupSummary($item);
            }
        }

        $total = $response->header('x-total-count');
        return new GroupList($groups, $total !== null && ctype_digit($total) ? (int) $total : null);
    }

    /**
     * Create a group and add the participants.
     *
     * @param list<string> $participants Phone numbers (international format) or JIDs
     * @param string|null $description Set right after the group is created
     */
    public function create(string $name, array $participants, ?string $description = null): GroupInfoResult
    {
        return new GroupInfoResult($this->post('/groups/create', Field::compact([
            'name' => $name,
            'participants' => $participants,
            'description' => $description,
        ])));
    }

    /**
     * Add, remove, promote or demote members. Admins only. The request succeeds once
     * WhatsApp answers; each member's outcome is in `participants`.
     *
     * @param list<string> $participants Phone numbers or JIDs; one that cannot be resolved fails the whole request
     * @param string $action One of {@see \WiApi\Enum\ParticipantAction}
     */
    public function updateParticipants(string $groupJid, array $participants, string $action): UpdateParticipantsResult
    {
        return new UpdateParticipantsResult($this->post('/groups/participants', [
            'groupJid' => $groupJid,
            'participants' => $participants,
            'action' => $action,
        ]));
    }

    /** @param list<string> $participants */
    public function addParticipants(string $groupJid, array $participants): UpdateParticipantsResult
    {
        return $this->updateParticipants($groupJid, $participants, Enum\ParticipantAction::ADD);
    }

    /** @param list<string> $participants */
    public function removeParticipants(string $groupJid, array $participants): UpdateParticipantsResult
    {
        return $this->updateParticipants($groupJid, $participants, Enum\ParticipantAction::REMOVE);
    }

    /**
     * Make members admins.
     *
     * @param list<string> $participants
     */
    public function promoteParticipants(string $groupJid, array $participants): UpdateParticipantsResult
    {
        return $this->updateParticipants($groupJid, $participants, Enum\ParticipantAction::PROMOTE);
    }

    /**
     * Remove admin rights.
     *
     * @param list<string> $participants
     */
    public function demoteParticipants(string $groupJid, array $participants): UpdateParticipantsResult
    {
        return $this->updateParticipants($groupJid, $participants, Enum\ParticipantAction::DEMOTE);
    }

    /** Group details: members, admins, settings and the session's own role (`me`). */
    public function info(string $groupJid): GroupInfoResult
    {
        return new GroupInfoResult($this->post('/groups/info', ['groupJid' => $groupJid]));
    }

    /** Members with their role (`participant`, `admin`, `superadmin`) and phone JID when known. */
    public function participantsDetailed(string $groupJid): DetailedParticipantsResult
    {
        return new DetailedParticipantsResult($this->post('/groups/participants/detailed', ['groupJid' => $groupJid]));
    }

    /**
     * Current invite link.
     *
     * @return array{success?: bool, link: string}
     */
    public function inviteLink(string $groupJid): array
    {
        return $this->post('/groups/invitelink', ['groupJid' => $groupJid]);
    }

    /**
     * Invalidate the current invite link and get a new one. Admins only.
     *
     * @return array{success?: bool, link: string}
     */
    public function revokeInviteLink(string $groupJid): array
    {
        return $this->post('/groups/invitelink/revoke', ['groupJid' => $groupJid]);
    }

    /**
     * Details of a group before joining.
     *
     * @param string|array<string, mixed> $invite The invite code (last part of the link); `['link' => ...]`
     *        for the full link; or the invite that arrived as a message:
     *        `['groupJid' => ..., 'inviterJid' => ..., 'inviteCode' => ..., 'expiration' => ...]`
     */
    public function inviteInfo(string|array $invite): GroupInfoResult
    {
        return new GroupInfoResult($this->post('/groups/inviteinfo', self::inviteBody($invite)));
    }

    /**
     * Join a group by invite code (the last part of the link) or full link (`['link' => ...]`).
     *
     * @param string|array{link: string} $invite
     * @return array{success: bool, groupJid: string, jid?: string}
     */
    public function join(string|array $invite): array
    {
        return $this->post('/groups/join', self::inviteBody($invite));
    }

    /** @return array<mixed> */
    public function leave(string $groupJid): array
    {
        return $this->post('/groups/leave', ['groupJid' => $groupJid]);
    }

    /**
     * Rename the group (up to 100 characters).
     *
     * @return array<mixed>
     */
    public function setName(string $groupJid, string $name): array
    {
        return $this->post('/groups/name', ['groupJid' => $groupJid, 'name' => $name]);
    }

    /**
     * Change the group description.
     *
     * @return array<mixed>
     */
    public function setTopic(string $groupJid, string $topic): array
    {
        return $this->post('/groups/topic', ['groupJid' => $groupJid, 'topic' => $topic]);
    }

    /**
     * Set the group photo from an `http(s)` URL or a base64 image (with or without a data URI
     * prefix) in `$image`, or from a file uploaded with {@see Media::upload()} in `$mediaId`.
     *
     * @return array<mixed>
     */
    public function setPhoto(string $groupJid, ?string $image = null, ?string $mediaId = null): array
    {
        if (($image === null) === ($mediaId === null)) {
            throw new \InvalidArgumentException('wi-api: pass exactly one of image or mediaId');
        }
        return $this->post('/groups/photo', Field::compact(['groupJid' => $groupJid, 'image' => $image, 'mediaId' => $mediaId]));
    }

    /** @return array<mixed> */
    public function removePhoto(string $groupJid): array
    {
        return $this->post('/groups/photo/remove', ['groupJid' => $groupJid]);
    }

    /**
     * True: only admins send messages.
     *
     * @return array<mixed>
     */
    public function setAnnounce(string $groupJid, bool $announce): array
    {
        return $this->post('/groups/announce', ['groupJid' => $groupJid, 'announce' => $announce]);
    }

    /**
     * True: only admins edit name, description and photo.
     *
     * @return array<mixed>
     */
    public function setLocked(string $groupJid, bool $locked): array
    {
        return $this->post('/groups/locked', ['groupJid' => $groupJid, 'locked' => $locked]);
    }

    /**
     * Disappearing messages, in seconds: one of {@see \WiApi\Enum\GroupEphemeral} (0, 86400, 604800 or 7776000).
     *
     * @return array<mixed>
     */
    public function setEphemeral(string $groupJid, int $expiration): array
    {
        return $this->post('/groups/ephemeral', ['groupJid' => $groupJid, 'expiration' => $expiration]);
    }

    /**
     * Send the group invite card to each number. Admins only; per-number failures go in `failed`.
     *
     * @param list<string> $numbers Numbers or JIDs that receive the invite
     * @param string|null $description Caption of the invite card
     * @return array{sent: list<string>, failed?: list<string>}
     */
    public function sendInvite(string $groupJid, array $numbers, ?string $description = null): array
    {
        return $this->post('/groups/send-invite', Field::compact([
            'groupJid' => $groupJid,
            'numbers' => $numbers,
            'description' => $description,
        ]));
    }

    /**
     * Pending join requests (needs join approval on). Admins only.
     *
     * @return list<array{jid: string, requestedAt: string}>
     */
    public function joinRequests(string $groupJid): array
    {
        $data = $this->post('/groups/join-requests', ['groupJid' => $groupJid]);
        return is_array($data['requests'] ?? null) ? $data['requests'] : [];
    }

    /**
     * Approve or reject join requests. Admins only.
     *
     * @param list<string> $jids
     * @param string $action One of {@see \WiApi\Enum\JoinRequestAction}
     * @return list<array<string, mixed>> the members the action applied to
     */
    public function updateJoinRequests(string $groupJid, array $jids, string $action): array
    {
        $data = $this->post('/groups/join-requests/update', [
            'groupJid' => $groupJid,
            'jids' => $jids,
            'action' => $action,
        ]);
        return is_array($data['updated'] ?? null) ? $data['updated'] : [];
    }

    /**
     * True: people using the invite link wait for approval. Admins only.
     *
     * @return array<mixed>
     */
    public function setJoinApproval(string $groupJid, bool $enabled): array
    {
        return $this->post('/groups/settings/join-approval', ['groupJid' => $groupJid, 'enabled' => $enabled]);
    }

    /**
     * Who can add members: one of {@see \WiApi\Enum\MemberAddMode}. Admins only.
     *
     * @return array<mixed>
     */
    public function setMemberAddMode(string $groupJid, string $mode): array
    {
        return $this->post('/groups/settings/member-add-mode', ['groupJid' => $groupJid, 'mode' => $mode]);
    }

    /**
     * @param string|array<string, mixed> $invite
     * @return array<string, mixed>
     */
    private static function inviteBody(string|array $invite): array
    {
        return is_string($invite) ? ['inviteCode' => $invite] : $invite;
    }
}
