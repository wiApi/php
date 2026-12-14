<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/**
 * An uploaded file. Send it with its `mediaId` instead of a public URL.
 * `$raw` keeps the whole answer, extra fields included.
 */
class Media
{
    public readonly string $mediaId;
    /** One of {@see \WiApi\Enum\MediaStatus}, or a value a newer server added. */
    public readonly string $status;
    public readonly ?string $filename;
    public readonly ?string $mimeType;
    public readonly ?string $detectedMime;
    public readonly ?int $sizeBytes;
    public readonly ?string $sha256;
    public readonly ?string $purpose;
    /** `upload`, `import` or a value a newer server added. */
    public readonly ?string $source;
    public readonly ?string $createdAt;
    public readonly ?string $uploadedAt;
    public readonly ?string $expiresAt;
    /** @var array{code: string, message: string}|null */
    public readonly ?array $error;
    /** Temporary (15 min) download URL. */
    public readonly ?string $downloadUrl;
    /** @var array<mixed> */
    public readonly array $raw;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        $this->mediaId = Field::string($data, 'mediaId') ?? '';
        $this->status = Field::string($data, 'status') ?? '';
        $this->filename = Field::string($data, 'filename');
        $this->mimeType = Field::string($data, 'mimeType');
        $this->detectedMime = Field::string($data, 'detectedMime');
        $this->sizeBytes = Field::int($data, 'sizeBytes');
        $this->sha256 = Field::string($data, 'sha256');
        $this->purpose = Field::string($data, 'purpose');
        $this->source = Field::string($data, 'source');
        $this->createdAt = Field::string($data, 'createdAt');
        $this->uploadedAt = Field::string($data, 'uploadedAt');
        $this->expiresAt = Field::string($data, 'expiresAt');
        $error = Field::array($data, 'error');
        $this->error = $error === null ? null : [
            'code' => Field::string($error, 'code') ?? '',
            'message' => Field::string($error, 'message') ?? '',
        ];
        $this->downloadUrl = Field::string($data, 'downloadUrl');
        $this->raw = $data;
    }
}
