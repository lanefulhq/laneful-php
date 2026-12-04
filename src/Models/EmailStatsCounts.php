<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Email event counts of one day or month, or of the whole range ($startDate and $endDate are null
 * on totals). Events are counted on the UTC day they happened, so $delivered can exceed $sent.
 */
final class EmailStatsCounts implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly int $sent = 0,
        public readonly int $delivered = 0,
        public readonly int $hardBounces = 0,
        public readonly int $softBounces = 0,
        public readonly int $drops = 0,
        public readonly int $spamComplaints = 0,
        public readonly int $unsubscribes = 0,
        public readonly int $opens = 0,
        public readonly int $clicks = 0
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            startDate: isset($data['start_date']) ? (string) $data['start_date'] : null,
            endDate: isset($data['end_date']) ? (string) $data['end_date'] : null,
            sent: (int) ($data['sent'] ?? 0),
            delivered: (int) ($data['delivered'] ?? 0),
            hardBounces: (int) ($data['hard_bounces'] ?? 0),
            softBounces: (int) ($data['soft_bounces'] ?? 0),
            drops: (int) ($data['drops'] ?? 0),
            spamComplaints: (int) ($data['spam_complaints'] ?? 0),
            unsubscribes: (int) ($data['unsubscribes'] ?? 0),
            opens: (int) ($data['opens'] ?? 0),
            clicks: (int) ($data['clicks'] ?? 0)
        );
    }
}
