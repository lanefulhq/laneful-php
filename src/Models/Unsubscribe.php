<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * An unsubscribed address and the groups it unsubscribed from.
 */
final class Unsubscribe implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param UnsubscribeGroup[] $unsubscribeGroups
     */
    public function __construct(
        public readonly string $email = '',
        public readonly array $unsubscribeGroups = [],
        public readonly int $createdAt = 0
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            email: (string) ($data['email'] ?? ''),
            unsubscribeGroups: array_map(
                static fn(array $item) => UnsubscribeGroup::fromArray($item),
                is_array($data['unsubscribe_groups'] ?? null) ? $data['unsubscribe_groups'] : []
            ),
            createdAt: (int) ($data['created_at'] ?? 0)
        );
    }
}
