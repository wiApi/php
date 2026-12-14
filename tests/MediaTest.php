<?php

declare(strict_types=1);

namespace WiApi\Tests;

use PHPUnit\Framework\TestCase;
use WiApi\Exception\WiException;
use WiApi\Http\Response;
use WiApi\Tests\Support\RecordingTransport;
use WiApi\Wi;

class MediaTest extends TestCase
{
    private const BASE = 'https://test.wi.api.br';
    private const UPLOAD_URL = 'https://up.test.wi.api.br/u/med_1?exp=1&sig=abc';

    private function created(array $extra = []): Response
    {
        return RecordingTransport::json($extra + [
            'mediaId' => 'med_1', 'status' => 'pending_upload', 'uploadUrl' => self::UPLOAD_URL, 'method' => 'PUT',
            'headers' => ['content-type' => 'application/pdf', 'x-amz-meta-k' => 'v'],
        ], 201);
    }

    private function ready(): Response
    {
        return RecordingTransport::json(['mediaId' => 'med_1', 'status' => 'ready', 'sizeBytes' => 5, 'mimeType' => 'application/pdf', 'sha256' => str_repeat('a', 64)]);
    }

    public function testCreateUploadPostsTheFileDescription(): void
    {
        $t = new RecordingTransport($this->created());
        $upload = (new Wi('key', self::BASE, 30, $t))->media->createUpload('a.pdf', 'application/pdf', 5, purpose: 'group_photo', ttlSeconds: 3600);

        $this->assertSame('POST', $t->last()->method);
        $this->assertSame(self::BASE . '/media/uploads', $t->last()->url);
        $this->assertSame(
            ['filename' => 'a.pdf', 'mimeType' => 'application/pdf', 'sizeBytes' => 5, 'purpose' => 'group_photo', 'ttlSeconds' => 3600],
            $t->lastBody(),
        );
        $this->assertSame('med_1', $upload->mediaId);
        $this->assertSame(self::UPLOAD_URL, $upload->uploadUrl);
    }

    public function testCompletePostsToTheMediaId(): void
    {
        $t = new RecordingTransport($this->ready());
        $media = (new Wi('key', self::BASE, 30, $t))->media->complete('med/1');

        $this->assertSame(self::BASE . '/media/med%2F1/complete', $t->last()->url);
        $this->assertSame('ready', $media->status);
        $this->assertSame(5, $media->sizeBytes);
    }

    public function testUploadReservesPutsWithoutTheApiKeyAndCompletes(): void
    {
        $t = new RecordingTransport([$this->created(), new Response(200, ''), $this->ready()]);
        $media = (new Wi('key', self::BASE, 30, $t))->media->upload('%PDF-', 'a.pdf', 'application/pdf');

        $this->assertSame(
            [['POST', self::BASE . '/media/uploads'], ['PUT', self::UPLOAD_URL], ['POST', self::BASE . '/media/med_1/complete']],
            array_map(fn ($r) => [$r->method, $r->url], $t->requests),
        );
        $this->assertSame([
            'filename' => 'a.pdf', 'mimeType' => 'application/pdf', 'sizeBytes' => 5, 'sha256' => hash('sha256', '%PDF-'),
        ], json_decode((string) $t->requests[0]->body, true));

        $put = $t->requests[1];
        $this->assertSame('%PDF-', $put->body);
        $this->assertNull($put->header('x-api-key'), 'the signed URL is the credential');
        $this->assertSame(['content-type' => 'application/pdf', 'x-amz-meta-k' => 'v'], $put->headers, 'exactly the headers the server sent');
        $this->assertSame('ready', $media->status);
    }

    public function testUploadFallsBackToTheMimeTypeHeaderWhenTheServerSendsNone(): void
    {
        $t = new RecordingTransport([RecordingTransport::json(['mediaId' => 'med_1', 'status' => 'pending_upload', 'uploadUrl' => self::UPLOAD_URL]), new Response(200, ''), $this->ready()]);
        (new Wi('key', self::BASE, 30, $t))->media->upload('x', 'a.bin');

        $this->assertSame(['content-type' => 'application/octet-stream'], $t->requests[1]->headers);
        $this->assertSame('PUT', $t->requests[1]->method);
    }

    public function testChecksumCanBeTurnedOffAndTheUploadTimeoutIsLong(): void
    {
        $t = new RecordingTransport([$this->created(), new Response(200, ''), $this->ready()]);
        (new Wi('key', self::BASE, 30, $t))->media->upload('x', 'a.bin', 'application/pdf', checksum: false);

        $this->assertArrayNotHasKey('sha256', json_decode((string) $t->requests[0]->body, true));
        $this->assertSame(30, (int) $t->requests[0]->timeout);
        $this->assertSame(300, (int) $t->requests[1]->timeout, 'a file upload outlasts one API call');

        $t = new RecordingTransport([$this->created(), new Response(200, ''), $this->ready()]);
        (new Wi('key', self::BASE, 30, $t))->media->upload('x', 'a.bin', 'application/pdf', uploadTimeout: 45);
        $this->assertSame(45, (int) $t->requests[1]->timeout);
    }

    public function testAFailedPutIsAnErrorAndCompleteIsNotCalled(): void
    {
        $t = new RecordingTransport([$this->created(), new Response(403, '<Error>SignatureDoesNotMatch</Error>')]);

        try {
            (new Wi('key', self::BASE, 30, $t))->media->upload('%PDF-', 'a.pdf', 'application/pdf');
            $this->fail('expected WiException');
        } catch (WiException $e) {
            $this->assertSame(403, $e->statusCode);
        }
        $this->assertCount(2, $t->requests, 'no complete call');
    }
}
