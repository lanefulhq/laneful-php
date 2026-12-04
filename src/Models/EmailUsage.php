<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Emails the organization sent over a range; $usage has one entry per day or month, oldest first,
 * including empty ones.
 */
final class EmailUsage implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param EmailUsageEntry[] $usage
     */
    public function __construct(
        public readonly string $startDate = '',
        public readonly string $endDate = '',
        public readonly string $granularity = '',
        public readonly int $totalSent = 0,
        public readonly array $usage = []
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            startDate: (string) ($data['start_date'] ?? ''),
            endDate: (string) ($data['end_date'] ?? ''),
            granularity: (string) ($data['granularity'] ?? ''),
            totalSent: (int) ($data['total']['sent'] ?? 0),
            usage: array_map(
                static fn(array $item) => EmailUsageEntry::fromArray($item),
                is_array($data['usage'] ?? null) ? $data['usage'] : []
            )
        );
    }
}
