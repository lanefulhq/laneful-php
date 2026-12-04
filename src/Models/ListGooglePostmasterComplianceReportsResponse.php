<?php

declare(strict_types=1);

namespace Laneful\Models;

use JsonSerializable;

/**
 * Paginated list of Google Postmaster compliance reports.
 */
final class ListGooglePostmasterComplianceReportsResponse implements JsonSerializable
{
    use ArraySerializable;

    /**
     * @param GooglePostmasterComplianceReport[] $complianceReports
     */
    public function __construct(
        public readonly array $complianceReports = [],
        public readonly ?string $nextCursor = null
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            complianceReports: array_map(
                static fn(array $item) => GooglePostmasterComplianceReport::fromArray($item),
                is_array($data['compliance_reports'] ?? null) ? $data['compliance_reports'] : []
            ),
            nextCursor: self::cursor($data)
        );
    }
}
