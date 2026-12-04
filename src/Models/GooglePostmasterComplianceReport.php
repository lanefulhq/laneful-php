<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Google's verdict on one Gmail bulk-sender requirement for a domain, as named by Google (e.g.
 * DMARC_POLICY, COMPLIANT); the overall verdict is the DELIVERABILITY_STATUS requirement.
 */
final class GooglePostmasterComplianceReport implements JsonSerializable
{
    use ArraySerializable;

    public function __construct(
        public readonly int $workspaceId = 0,
        public readonly string $domain = '',
        public readonly string $date = '',
        public readonly string $requirement = '',
        public readonly string $status = '',
        public readonly string $reason = ''
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            workspaceId: (int) ($data['workspace_id'] ?? 0),
            domain: (string) ($data['domain'] ?? ''),
            date: (string) ($data['date'] ?? ''),
            requirement: (string) ($data['requirement'] ?? ''),
            status: (string) ($data['status'] ?? ''),
            reason: (string) ($data['reason'] ?? '')
        );
    }
}
