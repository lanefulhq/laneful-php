<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * A DNS record a domain needs. Names and CNAME values are fully qualified and end with a dot;
 * TXT values are the literal record content. $purpose is return_path, dkim1, dkim2, dmarc or tracking
 * (the only optional record). For dmarc the value is a suggested record: if the domain already has
 * one, keep it (only one may exist). $status (verified, missing, invalid or multiple_records) and
 * $reportsToLaneful (dmarc only) are returned only by verifyDomain.
 */
final class DnsRecord implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly string $purpose = '',
        public readonly string $type = '',
        public readonly string $name = '',
        public readonly string $value = '',
        public readonly bool $required = false,
        public readonly bool $verified = false,
        public readonly ?string $status = null,
        public readonly ?bool $reportsToLaneful = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            purpose: (string) ($data['purpose'] ?? ''),
            type: (string) ($data['type'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            value: (string) ($data['value'] ?? ''),
            required: (bool) ($data['required'] ?? false),
            verified: (bool) ($data['verified'] ?? false),
            status: isset($data['status']) ? (string) $data['status'] : null,
            reportsToLaneful: isset($data['reports_to_laneful']) ? (bool) $data['reports_to_laneful'] : null
        );
    }
}
