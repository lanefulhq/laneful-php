<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Emails sent in one day or month (clipped to the requested range).
 */
final class EmailUsageEntry implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly string $startDate = '',
        public readonly string $endDate = '',
        public readonly int $sent = 0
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
            sent: (int) ($data['sent'] ?? 0)
        );
    }
}
