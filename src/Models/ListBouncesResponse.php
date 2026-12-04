<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated list of bounces.
 */
final class ListBouncesResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param Bounce[] $bounces
     */
    public function __construct(
        public readonly array $bounces = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            bounces: array_map(
                static fn(array $item) => Bounce::fromArray($item),
                is_array($data['bounces'] ?? null) ? $data['bounces'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
