<?php

declare(strict_types=1);

namespace WiApi\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use WiApi\Enum\GroupEphemeral;
use WiApi\Enum\JoinRequestAction;
use WiApi\Enum\MemberAddMode;
use WiApi\Groups;
use WiApi\Tests\Support\RecordingTransport;
use WiApi\Wi;

class GroupsTest extends TestCase
{
    private const BASE = 'https://test.wi.api.br';
    private const Q = '?session_id=Vendas%20%E2%80%93%20SP';

    private RecordingTransport $t;
    private Groups $groups;

    protected function setUp(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(['success' => true]));
        $this->groups = (new Wi('key', self::BASE, 30, $this->t))->session('Vendas – SP')->groups;
    }

    private function assertPost(string $path, array $body): void
    {
        $this->assertSame('POST', $this->t->last()->method);
        $this->assertSame(self::BASE . $path . self::Q, $this->t->last()->url);
        $this->assertSame($body, $this->t->lastBody());
        $this->assertNull($this->t->last()->header('x-instance'));
    }

    public function testListUsesTheSessionsGroupsPathAndReadsTheTotalHeader(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(
            [['jid' => '1@g.us', 'name' => 'Team', 'participants' => 12, 'announce' => true, 'score' => 0.9, 'extra' => 'kept']],
            200,
            ['X-Total-Count' => '37'],
        ));
        $groups = (new Wi('key', self::BASE, 30, $this->t))->session('Vendas – SP')->groups;

        $list = $groups->list(query: 'team', fields: ['jid', 'name'], participants: false, limit: 20, offset: 40);

        $this->assertSame(
            self::BASE . '/sessions/Vendas%20%E2%80%93%20SP/groups?query=team&fields=jid%2Cname&participants=false&limit=20&offset=40',
            $this->t->last()->url,
        );
        $this->assertSame(37, $list->total);
        $this->assertCount(1, $list->groups);
        $g = $list->groups[0];
        $this->assertSame('1@g.us', $g->jid);
        $this->assertSame(12, $g->participants, 'participants is the member COUNT');
        $this->assertTrue($g->announce);
        $this->assertSame(0.9, $g->score);
        $this->assertSame('kept', $g->raw['extra']);
        $this->assertNull($g->participantList);
    }

    public function testListWithoutPaginationHasNoTotalAndAcceptsTheWrappedShape(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(['groups' => [['jid' => '1@g.us'], ['jid' => '2@g.us']]]));
        $list = (new Wi('key', self::BASE, 30, $this->t))->session('s')->groups->list();

        $this->assertSame(self::BASE . '/sessions/s/groups', $this->t->last()->url);
        $this->assertNull($list->total);
        $this->assertSame(['1@g.us', '2@g.us'], array_map(fn ($g) => $g->jid, $list->groups));
    }

    public function testCreateAndInfoReturnTypedGroups(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(['success' => true, 'group' => [
            'jid' => '9@g.us', 'name' => 'New', 'participants' => 3, 'announce' => false, 'locked' => true,
            'memberAddMode' => 'admin_add', 'joinApprovalRequired' => true,
            'me' => ['jid' => '1@lid', 'isAdmin' => true, 'isSuperAdmin' => false],
            'participantList' => [['jid' => '2@lid', 'pn' => '2@s.whatsapp.net', 'isAdmin' => false, 'isSuperAdmin' => false]],
            'admins' => ['1@lid'],
        ]]));
        $groups = (new Wi('key', self::BASE, 30, $this->t))->session('Vendas – SP')->groups;

        $r = $groups->create('New', ['5511', '5522'], 'About');
        $this->assertPost('/groups/create', ['name' => 'New', 'participants' => ['5511', '5522'], 'description' => 'About']);
        $this->assertTrue($r->success);
        $this->assertSame('9@g.us', $r->group->jid);
        $this->assertSame(3, $r->group->participants);
        $this->assertTrue($r->group->locked);
        $this->assertTrue($r->group->me->isAdmin);
        $this->assertSame('2@s.whatsapp.net', $r->group->participantList[0]->pn);
        $this->assertSame(['1@lid'], $r->group->admins);

        $groups->info('9@g.us');
        $this->assertPost('/groups/info', ['groupJid' => '9@g.us']);
    }

    public function testParticipantActionsAndTheirOutcomes(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(['success' => false, 'participants' => [
            ['jid' => '1@s.whatsapp.net', 'success' => true],
            ['jid' => '2@s.whatsapp.net', 'pn' => '2@s.whatsapp.net', 'success' => false, 'status' => 403],
        ]]));
        $groups = (new Wi('key', self::BASE, 30, $this->t))->session('Vendas – SP')->groups;

        $r = $groups->updateParticipants('g@g.us', ['1', '2'], 'add');
        $this->assertPost('/groups/participants', ['groupJid' => 'g@g.us', 'participants' => ['1', '2'], 'action' => 'add']);
        $this->assertFalse($r->success);
        $this->assertTrue($r->participants[0]->success);
        $this->assertSame(403, $r->participants[1]->status);

        foreach (['removeParticipants' => 'remove', 'promoteParticipants' => 'promote', 'demoteParticipants' => 'demote', 'addParticipants' => 'add'] as $method => $action) {
            $groups->$method('g@g.us', ['1']);
            $this->assertSame($action, $this->t->lastBody()['action'], $method);
        }
    }

    public function testParticipantsDetailedAndInviteLinks(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json([
            'groupJid' => 'g@g.us',
            'participants' => [['jid' => '1@lid', 'role' => 'superadmin', 'phoneNumber' => '1@s.whatsapp.net']],
            'link' => 'https://chat.whatsapp.com/abc',
        ]));
        $groups = (new Wi('key', self::BASE, 30, $this->t))->session('Vendas – SP')->groups;

        $d = $groups->participantsDetailed('g@g.us');
        $this->assertPost('/groups/participants/detailed', ['groupJid' => 'g@g.us']);
        $this->assertSame('superadmin', $d->participants[0]->role);
        $this->assertSame('1@s.whatsapp.net', $d->participants[0]->phoneNumber);

        $this->assertSame('https://chat.whatsapp.com/abc', $groups->inviteLink('g@g.us')['link']);
        $this->assertPost('/groups/invitelink', ['groupJid' => 'g@g.us']);
        $groups->revokeInviteLink('g@g.us');
        $this->assertPost('/groups/invitelink/revoke', ['groupJid' => 'g@g.us']);
    }

    public function testInviteInfoAndJoinAcceptCodeLinkOrAMessageInvite(): void
    {
        $this->groups->inviteInfo('CODE');
        $this->assertPost('/groups/inviteinfo', ['inviteCode' => 'CODE']);

        $this->groups->inviteInfo(['link' => 'https://chat.whatsapp.com/CODE']);
        $this->assertPost('/groups/inviteinfo', ['link' => 'https://chat.whatsapp.com/CODE']);

        $this->groups->inviteInfo(['groupJid' => 'g@g.us', 'inviterJid' => 'u@s.whatsapp.net', 'inviteCode' => 'C', 'expiration' => 1900000000]);
        $this->assertPost('/groups/inviteinfo', ['groupJid' => 'g@g.us', 'inviterJid' => 'u@s.whatsapp.net', 'inviteCode' => 'C', 'expiration' => 1900000000]);

        $this->groups->join('CODE');
        $this->assertPost('/groups/join', ['inviteCode' => 'CODE']);
        $this->groups->join(['link' => 'https://chat.whatsapp.com/CODE']);
        $this->assertPost('/groups/join', ['link' => 'https://chat.whatsapp.com/CODE']);

        $this->groups->leave('g@g.us');
        $this->assertPost('/groups/leave', ['groupJid' => 'g@g.us']);
    }

    public function testSettingsRoutes(): void
    {
        $g = $this->groups;

        $g->setName('g@g.us', 'Name');
        $this->assertPost('/groups/name', ['groupJid' => 'g@g.us', 'name' => 'Name']);
        $g->setTopic('g@g.us', 'Topic');
        $this->assertPost('/groups/topic', ['groupJid' => 'g@g.us', 'topic' => 'Topic']);
        $g->removePhoto('g@g.us');
        $this->assertPost('/groups/photo/remove', ['groupJid' => 'g@g.us']);
        $g->setAnnounce('g@g.us', false);
        $this->assertPost('/groups/announce', ['groupJid' => 'g@g.us', 'announce' => false]);
        $g->setLocked('g@g.us', true);
        $this->assertPost('/groups/locked', ['groupJid' => 'g@g.us', 'locked' => true]);
        $g->setEphemeral('g@g.us', GroupEphemeral::DAYS_7);
        $this->assertPost('/groups/ephemeral', ['groupJid' => 'g@g.us', 'expiration' => 604800]);
        $g->setEphemeral('g@g.us', GroupEphemeral::OFF);
        $this->assertPost('/groups/ephemeral', ['groupJid' => 'g@g.us', 'expiration' => 0]);
        $g->setJoinApproval('g@g.us', true);
        $this->assertPost('/groups/settings/join-approval', ['groupJid' => 'g@g.us', 'enabled' => true]);
        $g->setMemberAddMode('g@g.us', MemberAddMode::ADMIN_ADD);
        $this->assertPost('/groups/settings/member-add-mode', ['groupJid' => 'g@g.us', 'mode' => 'admin_add']);
    }

    public function testSetPhotoTakesAnImageOrAMediaIdNeverBoth(): void
    {
        $this->groups->setPhoto('g@g.us', image: 'https://x/p.jpg');
        $this->assertPost('/groups/photo', ['groupJid' => 'g@g.us', 'image' => 'https://x/p.jpg']);

        $this->groups->setPhoto('g@g.us', mediaId: 'med_1');
        $this->assertPost('/groups/photo', ['groupJid' => 'g@g.us', 'mediaId' => 'med_1']);

        $this->expectException(InvalidArgumentException::class);
        $this->groups->setPhoto('g@g.us', 'https://x/p.jpg', 'med_1');
    }

    public function testInviteCardsAndJoinRequests(): void
    {
        $this->t = new RecordingTransport([
            RecordingTransport::json(['sent' => ['1'], 'failed' => ['2']]),
            RecordingTransport::json(['requests' => [['jid' => '1@lid', 'requestedAt' => '2026-01-01T00:00:00Z']]]),
            RecordingTransport::json(['updated' => [['jid' => '1@lid']]]),
        ]);
        $groups = (new Wi('key', self::BASE, 30, $this->t))->session('Vendas – SP')->groups;

        $r = $groups->sendInvite('g@g.us', ['1', '2'], 'Join us');
        $this->assertPost('/groups/send-invite', ['groupJid' => 'g@g.us', 'numbers' => ['1', '2'], 'description' => 'Join us']);
        $this->assertSame(['2'], $r['failed']);

        $requests = $groups->joinRequests('g@g.us');
        $this->assertPost('/groups/join-requests', ['groupJid' => 'g@g.us']);
        $this->assertSame('1@lid', $requests[0]['jid']);

        $updated = $groups->updateJoinRequests('g@g.us', ['1@lid'], JoinRequestAction::APPROVE);
        $this->assertPost('/groups/join-requests/update', ['groupJid' => 'g@g.us', 'jids' => ['1@lid'], 'action' => 'approve']);
        $this->assertSame('1@lid', $updated[0]['jid']);
    }
}
