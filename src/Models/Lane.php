<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A sending path: a dedicated IP ($ipLane) or an SMTP relay ($relayLane).
 */
final class Lane implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly string $laneId = '',
        public readonly int $organizationId = 0,
        public readonly int $createdAt = 0,
        public readonly string $title = '',
        public readonly ?IpLane $ipLane = null,
        public readonly ?RelayLane $relayLane = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            laneId: (string) ($data['lane_id'] ?? ''),
            organizationId: (int) ($data['organization_id'] ?? 0),
            createdAt: (int) ($data['created_at'] ?? 0),
            title: (string) ($data['title'] ?? ''),
            ipLane: is_array($data['ip_lane'] ?? null) ? IpLane::fromArray($data['ip_lane']) : null,
            relayLane: is_array($data['relay_lane'] ?? null) ? RelayLane::fromArray($data['relay_lane']) : null
        );
    }
}
