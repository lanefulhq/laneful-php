<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Deliverability health of one sending domain over the radar's window. $health is the worst band
 * reached; $dailyBands has one band per day, oldest first; $workspaceId is null when the domain isn't
 * in a workspace; $lowVolume means fewer than 100 messages a day.
 */
final class DomainFleetEntry implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param string[] $dailyBands
     * @param DomainFleetReason[] $reasons
     */
    public function __construct(
        public readonly string $domain = '',
        public readonly ?int $workspaceId = null,
        public readonly int $volume = 0,
        public readonly string $health = '',
        public readonly array $dailyBands = [],
        public readonly array $reasons = [],
        public readonly bool $lowVolume = false,
        public readonly ?string $firstInBandAt = null,
        public readonly string $computedAt = ''
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            domain: (string) ($data['domain'] ?? ''),
            workspaceId: isset($data['workspace_id']) ? (int) $data['workspace_id'] : null,
            volume: (int) ($data['volume'] ?? 0),
            health: (string) ($data['health'] ?? ''),
            dailyBands: array_map('strval', is_array($data['daily_bands'] ?? null) ? $data['daily_bands'] : []),
            reasons: array_map(
                static fn(array $item) => DomainFleetReason::fromArray($item),
                is_array($data['reasons'] ?? null) ? $data['reasons'] : []
            ),
            lowVolume: (bool) ($data['low_volume'] ?? false),
            firstInBandAt: isset($data['first_in_band_at']) ? (string) $data['first_in_band_at'] : null,
            computedAt: (string) ($data['computed_at'] ?? '')
        );
    }
}
