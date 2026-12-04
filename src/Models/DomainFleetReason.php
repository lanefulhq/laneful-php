<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Evidence behind a domain's health bands. $source is outlook_snds, postmaster_spam, event_spam,
 * soft_bounce_warning, bounce_critical, hard_bounce, dmarc_auth or dmarc_policy; $band is critical,
 * watch, healthy or nodata.
 */
final class DomainFleetReason implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly string $source = '',
        public readonly string $band = '',
        public readonly string $day = '',
        public readonly string $value = '',
        public readonly string $detail = '',
        public readonly ?string $metric = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            source: (string) ($data['source'] ?? ''),
            band: (string) ($data['band'] ?? ''),
            day: (string) ($data['day'] ?? ''),
            value: (string) ($data['value'] ?? ''),
            detail: (string) ($data['detail'] ?? ''),
            metric: isset($data['metric']) ? (string) $data['metric'] : null
        );
    }
}
