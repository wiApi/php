<?php

declare(strict_types=1);

namespace WiApi\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use WiApi\Session;
use WiApi\Tests\Support\RecordingTransport;
use WiApi\Wi;

class SessionRoutesTest extends TestCase
{
    private const BASE = 'https://test.wi.api.br';

    private RecordingTransport $t;
    private Session $session;

    protected function setUp(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(['success' => true, 'id' => 'm1']));
        $this->session = (new Wi('key', self::BASE, 30, $this->t))->session('Vendas – SP');
    }

    private function assertRequest(string $method, string $url, array $body): void
    {
        $r = $this->t->last();
        $this->assertSame($method, $r->method);
        $this->assertSame($url, $r->url);
        $this->assertSame($body, $this->t->lastBody());
    }

    private const S = self::BASE . '/sessions/Vendas%20%E2%80%93%20SP';
    private const Q = '?session_id=Vendas%20%E2%80%93%20SP';

    public function testSendTextSendsCamelCaseFieldsAndReplyToWins(): void
    {
        $this->session->sendText(
            '55',
            'hi @5511',
            quoted: 'old',
            mentions: ['5511@s.whatsapp.net'],
            mentionAll: false,
            replyTo: 'new',
            linkPreview: false,
        );
        $this->assertRequest('POST', self::S . '/messages/send-text', [
            'to' => '55',
            'text' => 'hi @5511',
            'mentions' => ['5511@s.whatsapp.net'],
            'mentionAll' => false,
            'replyTo' => 'new',
            'linkPreview' => false,
        ]);
    }

    public function testDeprecatedQuotedIsSentAsReplyTo(): void
    {
        $this->session->sendText('55', 'hi', 'prev');
        $body = $this->t->lastBody();
        $this->assertSame('prev', $body['replyTo']);
        $this->assertArrayNotHasKey('quoted', $body);
    }

    public function testMessageIdAndIdFillEachOther(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(['messageId' => 'a']));
        $session = (new Wi('key', self::BASE, 30, $this->t))->session('s');
        $r = $session->sendText('55', 'hi');
        $this->assertSame('a', $r['messageId']);
        $this->assertSame('a', $r['id']);

        $this->t = new RecordingTransport(RecordingTransport::json(['id' => 'b', 'replayed' => true]));
        $session = (new Wi('key', self::BASE, 30, $this->t))->session('s');
        $r = $session->sendText('55', 'hi', idempotencyKey: 'k');
        $this->assertSame('b', $r['messageId']);
        $this->assertTrue($r['replayed']);
    }

    public function testMediaSendsTakeUrlOrMediaIdAndReplyTo(): void
    {
        $this->session->sendImage('55', mediaId: 'med_1', caption: 'c', replyTo: 'r1');
        $this->assertRequest('POST', self::S . '/messages/send-image', [
            'to' => '55', 'mediaId' => 'med_1', 'caption' => 'c', 'replyTo' => 'r1',
        ]);

        $this->session->sendVideo('55', 'https://x/v.mp4', mentionAll: true);
        $this->assertRequest('POST', self::S . '/messages/send-video', [
            'to' => '55', 'url' => 'https://x/v.mp4', 'mentionAll' => true,
        ]);

        $this->session->sendAudio('55', mediaId: 'med_2', ptt: true);
        $this->assertRequest('POST', self::S . '/messages/send-audio', [
            'to' => '55', 'mediaId' => 'med_2', 'ptt' => true,
        ]);

        $this->session->sendDocument('55', mediaId: 'med_3', filename: 'a.pdf', mimetype: 'application/pdf');
        $this->assertRequest('POST', self::S . '/messages/send-document', [
            'to' => '55', 'mediaId' => 'med_3', 'filename' => 'a.pdf', 'mimetype' => 'application/pdf',
        ]);
    }

    public function testMediaSendNeedsExactlyOneSource(): void
    {
        foreach ([
            fn () => $this->session->sendImage('55'),
            fn () => $this->session->sendImage('55', 'https://x/a.jpg', mediaId: 'med_1'),
        ] as $call) {
            try {
                $call();
                $this->fail('expected InvalidArgumentException');
            } catch (InvalidArgumentException) {
            }
        }
        $this->assertSame([], $this->t->requests, 'nothing is sent');
    }

    public function testStickerPollLocationLinkAndVoice(): void
    {
        $this->session->sendSticker('55', 'https://x/s.webp', emojis: ['😀'], accessibilityLabel: 'smile', packName: 'p', publisher: 'q', audio: 'https://x/a.ogg', replyTo: 'r');
        $this->assertRequest('POST', self::S . '/messages/send-sticker', [
            'to' => '55', 'url' => 'https://x/s.webp', 'emojis' => ['😀'], 'accessibilityLabel' => 'smile',
            'packName' => 'p', 'publisher' => 'q', 'audio' => 'https://x/a.ogg', 'replyTo' => 'r',
        ]);

        $this->session->sendPoll('55', 'Q?', ['a', 'b'], maxAnswers: 2, endTime: 1900000000, hideParticipantName: true, allowAddOption: false, pollType: 'quiz', correctAnswer: 1);
        $this->assertRequest('POST', self::S . '/messages/send-poll', [
            'to' => '55', 'question' => 'Q?', 'options' => ['a', 'b'], 'multipleAnswers' => false, 'maxAnswers' => 2,
            'endTime' => 1900000000, 'hideParticipantName' => true, 'allowAddOption' => false,
            'pollType' => 'quiz', 'correctAnswer' => 1,
        ]);

        $this->session->sendLocation('55', -23.5, -46.6, 'SP', 'Av. Paulista');
        $this->assertRequest('POST', self::S . '/messages/send-location', [
            'to' => '55', 'latitude' => -23.5, 'longitude' => -46.6, 'title' => 'SP', 'address' => 'Av. Paulista',
        ]);

        $this->session->sendLink('55', 'https://wi.api.br', 'wi', 'WhatsApp API');
        $this->assertRequest('POST', self::S . '/messages/send-link', [
            'to' => '55', 'url' => 'https://wi.api.br', 'title' => 'wi', 'description' => 'WhatsApp API',
        ]);

        $this->session->sendVoice('55', 'Olá', ['provider' => 'openai', 'voiceId' => 'nova'], 'r1');
        $this->assertRequest('POST', self::S . '/messages/send-voice', [
            'to' => '55', 'text' => 'Olá', 'voice' => ['provider' => 'openai', 'voiceId' => 'nova'], 'replyTo' => 'r1',
        ]);
    }

    public function testInteractiveSendsNameTheSessionInTheQuery(): void
    {
        $this->session->sendButtons('55', 'Pick', [['id' => 'a', 'text' => 'A']], footer: 'f', replyTo: 'r', idempotencyKey: 'ik');
        $this->assertRequest('POST', self::BASE . '/chat/send/buttons' . self::Q, [
            'to' => '55', 'body' => 'Pick', 'footer' => 'f', 'buttons' => [['id' => 'a', 'text' => 'A']], 'replyTo' => 'r',
        ]);
        $this->assertSame('ik', $this->t->last()->header('idempotency-key'));
        $this->assertNull($this->t->last()->header('x-instance'));

        $this->session->sendCta('55', 'Pay', [
            ['type' => 'url', 'text' => 'Open', 'url' => 'https://x'],
            ['type' => 'copy', 'text' => 'Copy', 'code' => '000'],
            ['type' => 'call', 'text' => 'Call', 'phone' => '551199'],
        ], header: ['image' => 'https://x/i.png']);
        $this->assertRequest('POST', self::BASE . '/chat/send/cta' . self::Q, [
            'to' => '55', 'body' => 'Pay', 'header' => ['image' => 'https://x/i.png'], 'buttons' => [
                ['type' => 'url', 'text' => 'Open', 'url' => 'https://x'],
                ['type' => 'copy', 'text' => 'Copy', 'code' => '000'],
                ['type' => 'call', 'text' => 'Call', 'phone' => '551199'],
            ],
        ]);

        $sections = [['title' => 'S', 'rows' => [['id' => 'r1', 'title' => 'R', 'description' => 'd']]]];
        $this->session->sendList('55', 'T', 'B', 'Open', $sections);
        $this->assertRequest('POST', self::BASE . '/chat/send/list' . self::Q, [
            'to' => '55', 'title' => 'T', 'body' => 'B', 'buttonText' => 'Open', 'sections' => $sections,
        ]);
    }

    public function testEditDeleteAndCheckNumber(): void
    {
        $r = $this->session->editMessage('55', 'm1', 'new', mentions: ['1@s.whatsapp.net'], linkPreview: false);
        $this->assertRequest('POST', self::BASE . '/chat/send/edit' . self::Q, [
            'to' => '55', 'id' => 'm1', 'text' => 'new', 'mentions' => ['1@s.whatsapp.net'], 'linkPreview' => false,
        ]);
        $this->assertSame('m1', $r['messageId']);

        $this->session->deleteMessage('123@g.us', 'm2', fromMe: false, participant: '9@s.whatsapp.net');
        $this->assertRequest('POST', self::BASE . '/chat/delete' . self::Q, [
            'to' => '123@g.us', 'id' => 'm2', 'fromMe' => false, 'participant' => '9@s.whatsapp.net',
        ]);

        $this->session->checkNumber('5511999999999');
        $this->assertRequest('POST', self::BASE . '/user/check' . self::Q, ['phone' => '5511999999999']);
    }

    public function testChatRoutesStayUnderTheSessionPath(): void
    {
        $this->session->react('55', 'm1', '👍');
        $this->assertRequest('POST', self::S . '/chat/react', ['to' => '55', 'messageId' => 'm1', 'emoji' => '👍']);

        $this->session->markRead('55@s.whatsapp.net', 'm9');
        $this->assertRequest('POST', self::S . '/chat/markread', ['chatId' => '55@s.whatsapp.net', 'lastMessageId' => 'm9']);

        $this->session->presence('55@s.whatsapp.net', 'recording');
        $this->assertRequest('POST', self::S . '/chat/presence', ['chatId' => '55@s.whatsapp.net', 'presence' => 'recording']);
    }

    public function testPauseResumeAndPairPhone(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json(['success' => true, 'paused' => true]));
        $session = (new Wi('key', self::BASE, 30, $this->t))->session('s');

        $this->assertTrue($session->pause()['paused']);
        $this->assertSame(self::BASE . '/sessions/s/pause', $this->t->last()->url);
        $this->assertSame('POST', $this->t->last()->method);

        $session->resume();
        $this->assertSame(self::BASE . '/sessions/s/resume', $this->t->last()->url);

        $session->connect();
        $this->assertSame(self::BASE . '/sessions/s/connect', $this->t->last()->url);
    }

    public function testStatusReturnsTheLongPollFields(): void
    {
        $this->t = new RecordingTransport(RecordingTransport::json([
            'connected' => true, 'status' => 'connected', 'paused' => false, 'canSend' => true,
            'statusVersion' => 42, 'changed' => true,
            'account' => ['type' => 'business', 'platform' => 'smba'],
            'lastDisconnect' => ['reason' => 'temporary_ban', 'at' => '2026-01-01T00:00:00Z', 'retryAfterSeconds' => 60],
        ]));
        $status = (new Wi('key', self::BASE, 30, $this->t))->session('s')->status(wait: 20, since: 41);

        $this->assertSame(42, $status['statusVersion']);
        $this->assertTrue($status['changed']);
        $this->assertSame('business', $status['account']['type']);
        $this->assertSame(60, $status['lastDisconnect']['retryAfterSeconds']);
    }
}
