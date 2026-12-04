<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated domain fleet radar, worst band first, then highest volume first.
 */
final class ListDomainFleetRadarResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param DomainFleetEntry[] $domains
     */
    public function __construct(
        public readonly array $domains = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            domains: array_map(
                static fn(array $item) => DomainFleetEntry::fromArray($item),
                is_array($data['domains'] ?? null) ? $data['domains'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
