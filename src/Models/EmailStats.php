<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Email events over a range; $stats has one entry per day or month, oldest first.
 */
final class EmailStats implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param EmailStatsCounts[] $stats
     */
    public function __construct(
        public readonly string $startDate,
        public readonly string $endDate,
        public readonly string $granularity,
        public readonly EmailStatsCounts $total,
        public readonly array $stats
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
            total: EmailStatsCounts::fromArray(is_array($data['total'] ?? null) ? $data['total'] : []),
            stats: array_map(
                static fn(array $item) => EmailStatsCounts::fromArray($item),
                is_array($data['stats'] ?? null) ? $data['stats'] : []
            )
        );
    }
}
