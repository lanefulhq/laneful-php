<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A group of lanes that email is sent through. $hourlyLimit is the most emails the track's IP
 * lanes may send per hour.
 */
final class Track implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param string[] $tags
     */
    public function __construct(
        public readonly string $trackId = '',
        public readonly string $title = '',
        public readonly string $type = '',
        public readonly array $tags = [],
        public readonly int $hourlyLimit = 0,
        public readonly int $createdAt = 0
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (isset($data['track']) && is_array($data['track'])) {
            $data = $data['track'];
        }

        return new self(
            trackId: (string) ($data['track_id'] ?? ''),
            title: (string) ($data['title'] ?? ''),
            type: (string) ($data['type'] ?? ''),
            tags: array_map('strval', is_array($data['tags'] ?? null) ? $data['tags'] : []),
            hourlyLimit: (int) ($data['hourly_limit'] ?? 0),
            createdAt: (int) ($data['created_at'] ?? 0)
        );
    }
}
