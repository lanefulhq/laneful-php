<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Request body to create or update an API key. Creating needs $name and $trackId; when updating,
 * null fields are left unchanged. $allowedIps lists IPv4 addresses or CIDR ranges; [] allows any IP.
 */
final class ApiKeyRequest implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param string[]|null $allowedIps
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $trackId = null,
        public readonly ?array $allowedIps = null
    ) {
    }
}
