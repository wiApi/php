<?php

declare(strict_types=1);

namespace WiApi;

use WiApi\Internal\Field;
use WiApi\Model\Media as MediaFile;
use WiApi\Model\MediaUpload;

/**
 * Upload a file once and send it by `mediaId` instead of a public URL
 * (`$wi->media`): `POST /media/uploads`, then `PUT uploadUrl`, then
 * `POST /media/{id}/complete`.
 */
class Media
{
    /** Large videos take longer than one API call to upload (seconds). */
    private const DEFAULT_UPLOAD_TIMEOUT = 300;

    public function __construct(private readonly Wi $client)
    {
    }

    /**
     * Reserve a `mediaId` and a single-use upload URL (valid 15 minutes).
     *
     * @param int $sizeBytes Exact size in bytes
     * @param string|null $sha256 Hex SHA-256 of the bytes (64 characters); checked on upload when sent
     * @param string|null $purpose One of {@see \WiApi\Enum\MediaPurpose}
     * @param int|null $ttlSeconds How long the file stays available (60 s to 7 days, default 24 h)
     */
    public function createUpload(
        string $filename,
        string $mimeType,
        int $sizeBytes,
        ?string $sha256 = null,
        ?string $purpose = null,
        ?int $ttlSeconds = null,
    ): MediaUpload {
        return new MediaUpload($this->client->request('POST', '/media/uploads', Field::compact([
            'filename' => $filename,
            'mimeType' => $mimeType,
            'sizeBytes' => $sizeBytes,
            'sha256' => $sha256,
            'purpose' => $purpose,
            'ttlSeconds' => $ttlSeconds,
        ])));
    }

    /** Confirm the upload and get the media metadata. Idempotent. */
    public function complete(string $mediaId): MediaFile
    {
        return new MediaFile($this->client->request('POST', '/media/' . rawurlencode($mediaId) . '/complete'));
    }

    /**
     * Upload bytes in one call: reserves the upload, `PUT`s the bytes to the signed URL
     * (no API key is sent there) and confirms it. Returns the media, whose `mediaId` goes
     * in any media send. A failed `PUT` throws and `complete` is not called.
     *
     * @example
     * $media = $wi->media->upload(file_get_contents('report.pdf'), 'report.pdf', 'application/pdf');
     * $session->sendDocument(to: '5511999999999', mediaId: $media->mediaId, filename: 'report.pdf');
     *
     * @param string $bytes The file content
     * @param string|null $mimeType Declared type; default `application/octet-stream`
     * @param string|null $purpose One of {@see \WiApi\Enum\MediaPurpose}
     * @param bool $checksum Send the SHA-256 so the server checks the bytes (default true)
     * @param int|null $uploadTimeout Timeout of the byte upload, in seconds. Default: 5 minutes
     *        or the client timeout, whichever is longer
     */
    public function upload(
        string $bytes,
        string $filename,
        ?string $mimeType = null,
        ?string $purpose = null,
        ?int $ttlSeconds = null,
        bool $checksum = true,
        ?int $uploadTimeout = null,
    ): MediaFile {
        $mimeType = $mimeType !== null && $mimeType !== '' ? $mimeType : 'application/octet-stream';

        $upload = $this->createUpload(
            $filename,
            $mimeType,
            strlen($bytes),
            $checksum ? hash('sha256', $bytes) : null,
            $purpose,
            $ttlSeconds,
        );

        $this->client->put(
            $upload->uploadUrl,
            // Exactly the headers the server asks for; they already name the type.
            $upload->headers ?? ['content-type' => $mimeType],
            $bytes,
            $uploadTimeout ?? max($this->client->timeout, self::DEFAULT_UPLOAD_TIMEOUT),
            $upload->method ?? 'PUT',
        );

        return $this->complete($upload->mediaId);
    }
}
