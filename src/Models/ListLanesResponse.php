<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated list of lanes.
 */
final class ListLanesResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param Lane[] $lanes
     */
    public function __construct(
        public readonly array $lanes = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            lanes: array_map(
                static fn(array $item) => Lane::fromArray($item),
                is_array($data['lanes'] ?? null) ? $data['lanes'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
