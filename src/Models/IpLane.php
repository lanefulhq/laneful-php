<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * The IP of an IP lane, assigned by Laneful.
 */
final class IpLane implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly string $ip = ''
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            ip: (string) ($data['ip'] ?? '')
        );
    }
}
