<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated list of unsubscribes.
 */
final class ListUnsubscribesResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param Unsubscribe[] $unsubscribes
     */
    public function __construct(
        public readonly array $unsubscribes = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            unsubscribes: array_map(
                static fn(array $item) => Unsubscribe::fromArray($item),
                is_array($data['unsubscribes'] ?? null) ? $data['unsubscribes'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
