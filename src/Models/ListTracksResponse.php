<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated list of tracks.
 */
final class ListTracksResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param Track[] $tracks
     */
    public function __construct(
        public readonly array $tracks = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            tracks: array_map(
                static fn(array $item) => Track::fromArray($item),
                is_array($data['tracks'] ?? null) ? $data['tracks'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
