<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Mail of one track queued for delivery; $isp is keyed by mailbox provider.
 */
final class TrackQueueDepth implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param array<string, int> $isp
     */
    public function __construct(
        public readonly int $total = 0,
        public readonly array $isp = []
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            total: (int) ($data['total'] ?? 0),
            isp: array_map('intval', is_array($data['isp'] ?? null) ? $data['isp'] : [])
        );
    }
}
