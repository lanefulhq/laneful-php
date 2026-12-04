<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A workspace API key, used to send email for that workspace. Email sent with it goes through
 * $trackId (a domain's emailTrackId overrides it); empty $allowedIps allows any IP; $key is the secret,
 * returned only by createApiKey.
 */
final class ApiKey implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param string[] $allowedIps
     */
    public function __construct(
        public readonly string $apiKeyId = '',
        public readonly int $workspaceId = 0,
        public readonly string $name = '',
        public readonly string $trackId = '',
        public readonly array $allowedIps = [],
        public readonly int $createdAt = 0,
        public readonly ?string $key = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (isset($data['api_key']) && is_array($data['api_key'])) {
            $data = $data['api_key'];
        }

        return new self(
            apiKeyId: (string) ($data['api_key_id'] ?? ''),
            workspaceId: (int) ($data['workspace_id'] ?? 0),
            name: (string) ($data['name'] ?? ''),
            trackId: (string) ($data['track_id'] ?? ''),
            allowedIps: array_map('strval', is_array($data['allowed_ips'] ?? null) ? $data['allowed_ips'] : []),
            createdAt: (int) ($data['created_at'] ?? 0),
            key: isset($data['key']) ? (string) $data['key'] : null
        );
    }
}
