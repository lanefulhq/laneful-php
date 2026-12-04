<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * SMTP relay of a relay lane. Set $password when creating a relay lane; the API never returns it.
 */
final class RelayLane implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly string $hostname = '',
        public readonly string $username = '',
        public readonly int $port = 0,
        public readonly bool $useTls = false,
        public readonly ?string $password = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            hostname: (string) ($data['hostname'] ?? ''),
            username: (string) ($data['username'] ?? ''),
            port: (int) ($data['port'] ?? 0),
            useTls: (bool) ($data['use_tls'] ?? false)
        );
    }
}
