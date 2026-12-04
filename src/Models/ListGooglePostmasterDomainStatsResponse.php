<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated list of Google Postmaster domain stats.
 */
final class ListGooglePostmasterDomainStatsResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param GooglePostmasterDomainStats[] $domainStats
     */
    public function __construct(
        public readonly array $domainStats = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            domainStats: array_map(
                static fn(array $item) => GooglePostmasterDomainStats::fromArray($item),
                is_array($data['domain_stats'] ?? null) ? $data['domain_stats'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
