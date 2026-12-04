<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Mail currently queued for delivery, keyed by track ID. $enabled is false when queue depth isn't
 * enabled (enterprise only); $complete is false when the counts are a lower bound.
 */
final class QueueDepth implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param array<string, TrackQueueDepth> $tracks
     */
    public function __construct(
        public readonly bool $enabled = false,
        public readonly bool $complete = false,
        public readonly array $tracks = []
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            enabled: (bool) ($data['enabled'] ?? false),
            complete: (bool) ($data['complete'] ?? false),
            tracks: array_map(
                static fn(array $item) => TrackQueueDepth::fromArray($item),
                is_array($data['tracks'] ?? null) ? $data['tracks'] : []
            )
        );
    }
}
