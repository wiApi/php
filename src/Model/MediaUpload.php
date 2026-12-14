<?php

declare(strict_types=1);

namespace WiApi\Model;

use WiApi\Internal\Field;

/** A reserved `mediaId` and the single-use URL (15 minutes) that takes its bytes. */
final class MediaUpload extends Media
{
    /** Single-use URL for the bytes. No API key goes there: the URL is the credential. */
    public readonly string $uploadUrl;
    /** Host of `uploadUrl`, for an egress allowlist. */
    public readonly ?string $uploadHost;
    public readonly ?string $method;
    /** Headers the upload must carry, exactly. @var array<string, string>|null */
    public readonly ?array $headers;
    public readonly ?int $maxSizeBytes;

    /** @param array<mixed> $data */
    public function __construct(array $data)
    {
        parent::__construct($data);
        $this->uploadUrl = Field::string($data, 'uploadUrl') ?? '';
        $this->uploadHost = Field::string($data, 'uploadHost');
        $this->method = Field::string($data, 'method');
        $headers = Field::array($data, 'headers');
        $this->headers = $headers === null ? null : array_map('strval', array_filter($headers, 'is_scalar'));
        $this->maxSizeBytes = Field::int($data, 'maxSizeBytes');
    }
}
